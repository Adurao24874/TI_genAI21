#!/usr/bin/env python3
import os,sys
sys.path.insert(0, os.path.abspath('.'))
from services import db
conn = db.connect(autocommit=True)
print('Columns:', db.get_table_columns(conn,'property_inspection_speech_clubbed'))
conn.close()