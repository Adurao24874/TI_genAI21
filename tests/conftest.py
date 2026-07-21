import warnings

# Silence numpy/keras FutureWarning about `np.object` deprecation in third-party libs
warnings.filterwarnings("ignore", message=r".*np.object.*", category=FutureWarning)
