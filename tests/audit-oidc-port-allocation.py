"""Fault-inject ephemeral port reuse into the actual old and corrected allocators."""
import ast
import socket
import sys
from pathlib import Path

old_source, new_source = map(Path, sys.argv[1:])

def allocator(source, name, socket_module):
    tree = ast.parse(source.read_text())
    node = next(n for n in tree.body if isinstance(n, ast.FunctionDef) and n.name == name)
    namespace = {'socket': socket_module}
    exec(compile(ast.Module(body=[node], type_ignores=[]), str(source), 'exec'), namespace)
    return namespace[name]

native_socket = socket.socket
with native_socket() as probe:
    probe.bind(('127.0.0.1', 0))
    preferred = probe.getsockname()[1]

class PreferredSocket(native_socket):
    def bind(self, address):
        if address == ('127.0.0.1', 0):
            try:
                return super().bind(('127.0.0.1', preferred))
            except OSError:
                pass
        return super().bind(address)

class SocketModule:
    socket = PreferredSocket

old = allocator(old_source, 'port', SocketModule)
before = [old(), old(), old()]
after = allocator(new_source, 'ports', SocketModule)()
assert len(set(before)) == 1, before
assert len(after) == 3 and len(set(after)) == 3, after
ordinary = allocator(new_source, 'ports', socket)
for _ in range(32):
    assert len(set(ordinary())) == 3
print('PORT_COLLISION_BEFORE', before)
print('PORT_RESERVATION_AFTER', after)
print('PORT_ALLOCATION: one actual-source fault injection and 32 native controls passed')
