import numpy as np
print('has np.object?', hasattr(np,'object'))
print('object_ is present?', hasattr(np,'object_'))
print('np.object_ value:', getattr(np,'object_', None))
