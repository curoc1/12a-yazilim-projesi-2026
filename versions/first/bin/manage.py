#!/usr/bin/env python3
"""Own only this application's named container/network. Never reload a service."""
import argparse
import getpass
import json
import os
from pathlib import Path
import secrets
import socket
import subprocess
import urllib.request
import time

ROOT = Path(__file__).resolve().parent.parent
SETTINGS = json.loads((ROOT / 'config/runtime.json').read_text())
STATE = ROOT / 'runtime/listener.json'


def docker(*args, check=True):
    return subprocess.run(['/usr/bin/docker', *args], capture_output=True, text=True, check=check)


def stop():
    if not STATE.exists():
        print('No FirstVersion listener recorded.')
        return
    state = json.loads(STATE.read_text())
    if state['root'] != str(ROOT) or not state['name'].startswith('sts-firstversion-'):
        raise RuntimeError('Invalid application listener state')
    # Verify project label before acting on a potentially reused container name.
    inspect = docker('inspect', state['name'], check=False)
    if inspect.returncode == 0:
        config = json.loads(inspect.stdout)[0]
        if config['Config']['Labels'].get('sts.workspace') != str(ROOT):
            raise RuntimeError('Container does not belong to this workspace')
        docker('stop', '--time', '2', state['name'])
    docker('network', 'rm', state['network'], check=False)
    state['running'] = False
    STATE.write_text(json.dumps(state, indent=2))
    print('Only the recorded FirstVersion listener stopped.')


def start(data, port):
    directory = ROOT / data
    if not data.startswith('runtime/') or '..' in data or directory.resolve() != directory:
        raise RuntimeError('Use an in-workspace runtime directory without symlinks')
    if STATE.exists():
        old = json.loads(STATE.read_text())
        if old.get('running'):
            raise RuntimeError('Recorded listener already running; use status/stop first')
    with socket.socket() as probe:
        probe.bind(('127.0.0.1', port))
        port = probe.getsockname()[1]
    name = 'sts-firstversion-' + secrets.token_hex(5)
    network = name + '-net'
    docker('network', 'create', '--label', 'sts.workspace=' + str(ROOT), network)
    args = ['run', '-d', '--pull', 'never', '--rm', '--name', name, '--label', 'sts.workspace=' + str(ROOT),
            '--read-only', '--cap-drop', 'ALL', '--security-opt', 'no-new-privileges',
            '--user', f'{os.getuid()}:{os.getgid()}', '--mount', f'type=bind,source={ROOT},target=/app',
            '--workdir', '/app', '--network', network, '--publish', f'127.0.0.1:{port}:8080',
            '--log-driver', 'none', '--env', 'STS_DATA_DIR=/app/' + data,
            '--env', 'TMPDIR=/app/' + data, SETTINGS['image'], 'sh', '-c',
            'exec php -d display_errors=0 -S 0.0.0.0:8080 -t public public/router.php >> "$STS_DATA_DIR/server.log" 2>&1']
    directory.mkdir(parents=True, exist_ok=True, mode=0o700)
    try:
        docker(*args)
    except Exception:
        docker('network', 'rm', network, check=False)
        raise
    state = {'root': str(ROOT), 'name': name, 'network': network, 'url': f'http://127.0.0.1:{port}', 'data': data, 'running': True}
    STATE.write_text(json.dumps(state, indent=2))
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    for _ in range(40):
        try:
            with opener.open(state['url'] + '/health', timeout=1) as response:
                if response.status == 200:
                    print(state['url'])
                    return
        except OSError:
            time.sleep(.1)
    stop()
    raise RuntimeError('Listener health check failed')


def main():
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument('action', choices=['start', 'stop', 'status', 'provision'])
    parser.add_argument('--data', default=SETTINGS['default_data_dir'])
    parser.add_argument('--port', type=int, default=0)
    options = parser.parse_args()
    os.umask(0o077)
    if options.action == 'start':
        start(options.data, options.port)
    elif options.action == 'stop':
        stop()
    elif options.action == 'status':
        if STATE.exists():
            print(STATE.read_text())
        else:
            print('No FirstVersion listener recorded.')
    else:
        payload = {'username': input('Administrator username: '), 'email': input('Email: '), 'password': getpass.getpass('Initial password (12–72 bytes): ')}
        result = subprocess.run([str(ROOT / 'bin/php'), 'bin/console.php', 'bootstrap', options.data], cwd=ROOT, input=json.dumps(payload), text=True, capture_output=True)
        print(result.stdout or result.stderr, end='')
        raise SystemExit(result.returncode)


if __name__ == '__main__':
    main()
