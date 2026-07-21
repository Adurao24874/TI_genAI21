import os
import pymysql
from typing import List, Dict

# Lightweight credentials loader: prefer environment variables, else defaults
# Optionally consumes credentials.env at repo root if present and env not set

def _load_env_credentials() -> Dict[str, str]:
    creds: Dict[str, str] = {}
    root = os.path.abspath(os.path.join(os.path.dirname(__file__), os.pardir))
    env_path = os.path.join(root, 'credentials.env')
    if os.path.isfile(env_path):
        try:
            with open(env_path, 'r', encoding='utf-8') as f:
                for line in f:
                    s = line.strip()
                    if not s or s.startswith('#') or '=' not in s:
                        continue
                    k, v = s.split('=', 1)
                    k = k.strip()
                    v = v.strip().strip('"').strip("'")
                    if k:
                        creds[k] = v
        except Exception:
            pass
    return creds

_env_creds = _load_env_credentials()

def connect(autocommit: bool = True):
    host = os.environ.get('DB_HOST') or _env_creds.get('DB_HOST') or 'localhost'
    user = os.environ.get('DB_USERNAME') or _env_creds.get('DB_USERNAME') or 'root'
    password = os.environ.get('DB_PASSWORD') or _env_creds.get('DB_PASSWORD') or ''
    database = os.environ.get('DB_NAME') or _env_creds.get('DB_NAME') or 'pmg'
    return pymysql.connect(
        host=host,
        user=user,
        password=password,
        database=database,
        cursorclass=pymysql.cursors.DictCursor,
        autocommit=autocommit,
    )


# Backwards-compatible alias: some modules historically called `db.conn()`
# Add a thin wrapper so old call sites don't break when we standardized on `db.connect()`
def conn(*args, **kwargs):
    """Compatibility wrapper for `connect()` kept for older call sites.
    Prefer `db.connect()` in new code.
    """
    return connect(*args, **kwargs)


def get_table_columns(conn, table: str) -> List[str]:
    cols: List[str] = []
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT COLUMN_NAME
                  FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
                """,
                (table,)
            )
            for r in cur.fetchall() or []:
                cols.append(r['COLUMN_NAME'])
    except Exception:
        pass
    return cols


def get_text_columns(conn, table: str) -> List[str]:
    cols: List[str] = []
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT COLUMN_NAME, DATA_TYPE
                  FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
                """,
                (table,)
            )
            for r in cur.fetchall() or []:
                dt = (r.get('DATA_TYPE') or '').lower()
                if dt in ('varchar', 'text', 'mediumtext', 'longtext', 'char'):
                    cols.append(r['COLUMN_NAME'])
    except Exception:
        pass
    return cols


def get_embedding_like_columns(conn, table: str) -> List[str]:
    cols: List[str] = []
    try:
        with conn.cursor() as cur:
            cur.execute(
                """
                SELECT COLUMN_NAME
                  FROM INFORMATION_SCHEMA.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = %s
                   AND (COLUMN_NAME LIKE '%embed%' OR COLUMN_NAME LIKE '%embedding%' OR COLUMN_NAME LIKE '%club%')
                """,
                (table,)
            )
            for r in cur.fetchall() or []:
                cols.append(r['COLUMN_NAME'])
    except Exception:
        pass
    return cols
