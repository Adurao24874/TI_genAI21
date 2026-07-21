import pytest
import sys
rc = pytest.main(['-q'])
print('RC', rc)
sys.exit(rc)
