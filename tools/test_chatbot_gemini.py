#!/usr/bin/env python3
"""Quick test: instantiate PropertyChatbotAgent with Gemini backend and send a message."""
from __future__ import annotations
import os
import sys
import os
sys.path.insert(0, os.path.abspath(os.path.join(os.path.dirname(__file__), '..')))
from services.chatbot_agent import create_chatbot_agent, create_new_session

# Load GEMINI_API_KEY from credentials.env if present
env_path = os.path.join(os.path.dirname(__file__), '..', 'credentials.env')
if os.path.exists(env_path):
    with open(env_path, 'r') as f:
        for line in f:
            line = line.strip()
            if line and not line.startswith(';') and '=' in line:
                k, v = line.split('=', 1)
                os.environ[k.strip()] = v.strip().strip('"')

# Create agent using Gemini (explicit)
agent = create_chatbot_agent(api_key=None)
# If PropertyChatbotAgent auto-detected GEMINI and we want to ensure use_gemini=True,
# we can create explicitly, but create_chatbot_agent returns the default behavior.
try:
    # If agent has attribute use_gemini and it's False, recreate with explicit True and gemini model
    if not getattr(agent, 'use_gemini', False):
        agent = create_chatbot_agent(api_key=None)
        # try setting attribute directly (best-effort)
        if hasattr(agent, 'use_gemini'):
            agent.use_gemini = True

    context = create_new_session('test-gemini')
    res = agent.chat(context, "I want a 2 BHK apartment near Dona Paula under 2 Cr")
    print('Response:')
    print(res['message'])
except Exception as e:
    print('Test failed:', e)
