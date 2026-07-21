import importlib.util
spec = importlib.util.find_spec('tf_keras')
print('spec', spec)
if spec and spec.origin:
    import tf_keras
    import tf_keras.src.losses as losses
    print('losses file:', losses.__file__)
    with open(losses.__file__, 'r', encoding='utf-8') as f:
        src = f.read()
    print('has sparse_softmax_cross_entropy:', 'sparse_softmax_cross_entropy' in src)
    # print a small snippet around it if present
    idx = src.find('sparse_softmax_cross_entropy')
    if idx != -1:
        start = max(0, src.rfind('\n', 0, idx))
        print(src[start: idx+80])
else:
    print('tf_keras not found')
