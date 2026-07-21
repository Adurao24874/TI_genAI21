import os, json
print(json.dumps({
    'OPENAI_API_KEY': bool(os.getenv('OPENAI_API_KEY')),
    'GEMINI_API_KEY': bool(os.getenv('GEMINI_API_KEY')),
    'GITHUB_TOKEN': bool(os.getenv('GITHUB_TOKEN'))
}))
