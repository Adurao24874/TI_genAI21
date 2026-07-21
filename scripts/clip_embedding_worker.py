#!/usr/bin/env python
"""
CLIP Image Embedding Worker

Processes CLIP embedding job files created by image_ai.php.
Generates CLIP embeddings for images and stores them in the database.

Usage:
    python scripts/clip_embedding_worker.py [--once]
    
    --once: Process all pending jobs once and exit (don't loop)
"""

import os
import sys
import json
import time
import glob
import logging
import argparse
from pathlib import Path

# Add project root to path
project_root = Path(__file__).resolve().parent.parent
sys.path.insert(0, str(project_root))

# Configure logging
logging.basicConfig(
    level=logging.INFO,
    format='%(asctime)s - %(levelname)s - %(message)s'
)
logger = logging.getLogger(__name__)

# Load environment
try:
    from dotenv import load_dotenv
    load_dotenv(project_root / 'credentials.env')
except ImportError:
    pass

# Database connection
import pymysql
from pymysql.cursors import DictCursor

def get_db_connection():
    """Get database connection from environment variables."""
    return pymysql.connect(
        host=os.environ.get('DB_HOST', 'localhost'),
        user=os.environ.get('DB_USER', 'root'),
        password=os.environ.get('DB_PASSWORD', ''),
        database=os.environ.get('DB_NAME', 'pmg'),
        cursorclass=DictCursor,
        autocommit=True
    )


# CLIP model (lazy-loaded)
_clip_model = None

def get_clip_model():
    """Load CLIP model (cached)."""
    global _clip_model
    if _clip_model is None:
        logger.info("Loading CLIP model (clip-ViT-B-32)...")
        from sentence_transformers import SentenceTransformer
        _clip_model = SentenceTransformer('clip-ViT-B-32')
        logger.info("CLIP model loaded successfully")
    return _clip_model


def generate_clip_embedding(image_path: str) -> list:
    """Generate CLIP embedding for an image."""
    from PIL import Image
    import numpy as np
    
    if not os.path.exists(image_path):
        logger.error(f"Image not found: {image_path}")
        return None
    
    try:
        model = get_clip_model()
        img = Image.open(image_path).convert('RGB')
        embedding = model.encode(img, convert_to_numpy=True, show_progress_bar=False)
        return embedding.astype(np.float32).tolist()
    except Exception as e:
        logger.error(f"Failed to generate embedding for {image_path}: {e}")
        return None


def update_embedding_in_db(conn, pic_id: int, embedding: list, property_id: int):
    """Store embedding in database and update embedding_club_new."""
    try:
        embedding_json = json.dumps(embedding)
        
        with conn.cursor() as cur:
            # Update bImage_embedding in inspection_pics
            cur.execute(
                "UPDATE inspection_pics SET bImage_embedding=%s WHERE iPicID=%s",
                (embedding_json, pic_id)
            )
            logger.info(f"Saved bImage_embedding for iPicID={pic_id}")
            
            # Update embedding_club_new in property_inspection_speech_clubbed
            cur.execute(
                "SELECT iClubID, embedding_club_new FROM property_inspection_speech_clubbed "
                "WHERE iPropertyID=%s AND cStatus='A' LIMIT 1",
                (property_id,)
            )
            row = cur.fetchone()
            
            if row:
                # Append to existing
                existing = row.get('embedding_club_new')
                arr = []
                if existing:
                    try:
                        arr = json.loads(existing) if isinstance(existing, str) else existing
                    except:
                        arr = []
                arr.append(embedding)
                
                cur.execute(
                    "UPDATE property_inspection_speech_clubbed "
                    "SET embedding_club_new=%s, last_embedding_update=NOW() WHERE iClubID=%s",
                    (json.dumps(arr), row['iClubID'])
                )
                logger.info(f"Updated embedding_club_new for property {property_id} (total: {len(arr)} embeddings)")
            else:
                # Create new record
                cur.execute(
                    "INSERT INTO property_inspection_speech_clubbed "
                    "(iPropertyID, embedding_club_new, last_embedding_update, cStatus) "
                    "VALUES (%s, %s, NOW(), 'A')",
                    (property_id, json.dumps([embedding]))
                )
                logger.info(f"Created embedding_club_new for property {property_id}")
            
        return True
    except Exception as e:
        logger.error(f"Database update failed for iPicID={pic_id}: {e}")
        return False


def process_job_file(job_path: str, conn) -> bool:
    """Process a single CLIP embedding job file."""
    try:
        with open(job_path, 'r') as f:
            job = json.load(f)
        
        pic_id = job.get('iPicID')
        property_id = job.get('iPropertyID')
        filename = job.get('filename')
        image_path = job.get('imagePath')
        
        if not pic_id or not property_id:
            logger.error(f"Invalid job file (missing iPicID or iPropertyID): {job_path}")
            return False
        
        # Try to find the image at multiple locations
        possible_paths = [image_path] if image_path else []
        
        # Add fallback paths
        inspection_path = os.path.join(project_root, 'public', 'uploads', 'inspection_images')
        img_upload_path = os.path.join(project_root, 'public', 'uploads', 'img_upload')
        
        if filename:
            possible_paths.extend([
                os.path.join(img_upload_path, f'TMP_{filename}'),
                os.path.join(inspection_path, f'TMP_{filename}'),
                os.path.join(inspection_path, filename),
            ])
        
        # Find existing image (try candidate paths first)
        actual_path = None
        for path in possible_paths:
            if path and os.path.exists(path):
                actual_path = path
                break

        # DB fallback: if file not found, query inspection_pics for vName and construct final path
        if not actual_path:
            try:
                with conn.cursor() as cur:
                    cur.execute("SELECT vName FROM inspection_pics WHERE iPicID=%s LIMIT 1", (pic_id,))
                    row = cur.fetchone()
                    if row and row.get('vName'):
                        vname = row['vName']
                        cand = os.path.join(project_root, 'public', 'uploads', 'inspection_images', vname)
                        if os.path.exists(cand):
                            actual_path = cand
                            logger.info(f"Found image via DB lookup for iPicID={pic_id}: {cand}")
            except Exception as e:
                logger.debug(f"DB fallback failed for job {job_path}: {e}")

        if not actual_path:
            logger.error(f"Image not found for job {job_path}. Tried: {possible_paths} and DB lookup")
            return False
        
        logger.info(f"Processing iPicID={pic_id}: {actual_path}")
        
        # Check if embedding already exists
        with conn.cursor() as cur:
            cur.execute("SELECT bImage_embedding FROM inspection_pics WHERE iPicID=%s", (pic_id,))
            row = cur.fetchone()
            if row and row.get('bImage_embedding'):
                logger.info(f"iPicID={pic_id} already has embedding, skipping")
                return True  # Success - already done
        
        # Generate embedding
        embedding = generate_clip_embedding(actual_path)
        if not embedding:
            return False
        
        # Store in database
        return update_embedding_in_db(conn, pic_id, embedding, property_id)
        
    except Exception as e:
        logger.error(f"Failed to process job {job_path}: {e}")
        return False


def process_all_jobs(queue_dir: str, conn):
    """Process all pending job files in the queue directory."""
    job_files = glob.glob(os.path.join(queue_dir, 'clip_*.json'))
    
    if not job_files:
        return 0
    
    logger.info(f"Found {len(job_files)} pending CLIP embedding jobs")
    processed = 0
    
    for job_path in job_files:
        success = process_job_file(job_path, conn)
        if success:
            # Remove processed job file
            try:
                os.remove(job_path)
                processed += 1
            except Exception as e:
                logger.warning(f"Failed to remove job file {job_path}: {e}")
        else:
            # Move to failed directory
            failed_dir = os.path.join(queue_dir, 'failed')
            os.makedirs(failed_dir, exist_ok=True)
            try:
                os.rename(job_path, os.path.join(failed_dir, os.path.basename(job_path)))
            except Exception:
                pass
    
    return processed


def main():
    parser = argparse.ArgumentParser(description='CLIP Image Embedding Worker')
    parser.add_argument('--once', action='store_true', help='Process once and exit')
    args = parser.parse_args()
    
    queue_dir = project_root / 'tools' / 'clip_embed_queue'
    queue_dir.mkdir(parents=True, exist_ok=True)
    
    logger.info(f"CLIP Embedding Worker started")
    logger.info(f"Queue directory: {queue_dir}")
    
    conn = get_db_connection()
    
    if args.once:
        # Process all jobs once and exit
        processed = process_all_jobs(str(queue_dir), conn)
        logger.info(f"Processed {processed} jobs")
        conn.close()
        return
    
    # Continuous loop
    logger.info("Running in continuous mode (Ctrl+C to stop)")
    try:
        while True:
            try:
                processed = process_all_jobs(str(queue_dir), conn)
                if processed > 0:
                    logger.info(f"Processed {processed} CLIP embedding jobs")
            except Exception as e:
                logger.error(f"Error in processing loop: {e}")
                # Reconnect on error
                try:
                    conn.close()
                except:
                    pass
                conn = get_db_connection()
            
            time.sleep(5)  # Check every 5 seconds
            
    except KeyboardInterrupt:
        logger.info("Worker stopped by user")
    finally:
        conn.close()


if __name__ == '__main__':
    main()
