#!/usr/bin/env python3
import os,sys
sys.path.insert(0, os.path.abspath('.'))
import argparse
from services import db

parser = argparse.ArgumentParser()
parser.add_argument('club_id', type=int)
args = parser.parse_args()
conn = db.connect(autocommit=True)
cur = conn.cursor()
cur.execute('SELECT * FROM property_inspection_speech_clubbed WHERE iClubID=%s LIMIT 1', (args.club_id,))
print(cur.fetchone())
conn.close()