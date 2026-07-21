import json

import requests


def main():
	url = 'http://127.0.0.1:8810/search'
	body = {'query': 'sea view 3 cr apartment', 'limit': 5, 'search_type': 'text'}
	resp = requests.post(url, json=body, timeout=60)
	print('status', resp.status_code)
	print(resp.text)


if __name__ == '__main__':
	main()
