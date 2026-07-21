#!/usr/bin/env python3
"""
Local Whisper transcription script for PHP integration
Requires: pip install openai-whisper
Usage: python whisper_local.py <audio_file_path>
"""

import sys
import json
import os
import warnings

# Suppress warnings (like FP16 warnings)
warnings.filterwarnings("ignore")

# Test whisper import early
try:
    import whisper
except ImportError as e:
    error_result = {"error": f"Whisper package not installed or import failed: {str(e)}"}
    print(json.dumps(error_result))
    sys.exit(1)

def transcribe_audio(file_path):
    """
    Transcribe audio file using local Whisper model
    
    Args:
        file_path (str): Path to the audio file
        
    Returns:
        dict: Result with 'text' key or 'error' key
    """
    try:
        # Check if file exists
        if not os.path.exists(file_path):
            return {"error": f"Audio file not found: {file_path}"}
        
        # Load Whisper model (base is good balance of speed/accuracy)
        # Options: tiny, base, small, medium, large
        model = whisper.load_model("base")
        
        # Transcribe the audio
        result = model.transcribe(file_path)
        
        return {"text": result["text"].strip()}
        
    except ImportError as e:
        return {"error": f"Whisper package not installed or import failed: {str(e)}"}
    except Exception as e:
        return {"error": f"Transcription failed: {str(e)}"}

def main():
    """Main function to handle command line execution"""
    if len(sys.argv) != 2:
        error_result = {"error": "Usage: python whisper_local.py <audio_file>"}
        print(json.dumps(error_result))
        sys.exit(1)
    
    file_path = sys.argv[1]
    result = transcribe_audio(file_path)
    
    # Output JSON result for PHP to parse
    print(json.dumps(result, ensure_ascii=False))

if __name__ == "__main__":
    main()
