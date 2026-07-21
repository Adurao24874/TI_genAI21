p=r'C:/xampp/htdocs/internship/pmg_crm_stage/.venv/Lib/site-packages/tf_keras/src/losses.py'
s=open(p,'r',encoding='utf-8').read()
print('occurrences:', s.count('LABEL_DTYPES_FOR_LOSSES'))
for i,line in enumerate(s.splitlines()):
    if 'LABEL_DTYPES_FOR_LOSSES' in line:
        print(i+1, line)
# print a bit more context around the mapping
for i in range(max(1,2970), 3005):
    print(i, s.splitlines()[i-1])
