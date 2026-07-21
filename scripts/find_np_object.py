import sys,os
root=os.path.join(sys.prefix,'Lib','site-packages')
matches=[]
for dirpath,dirnames,filenames in os.walk(root):
    for fn in filenames:
        if fn.endswith('.py'):
            path=os.path.join(dirpath,fn)
            try:
                with open(path,'r',encoding='utf-8') as f:
                    txt=f.read()
                if 'np.object' in txt:
                    matches.append(path)
            except Exception:
                pass
print('Found',len(matches),'files')
for m in matches[:50]:
    print(m)
