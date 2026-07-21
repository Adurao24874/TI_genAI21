import ast

def find_bad_tries(filename):
    with open(filename, 'r', encoding='utf-8') as f:
        src = f.read()
    tree = ast.parse(src, filename)
    class V(ast.NodeVisitor):
        def visit_Try(self, node):
            if not node.handlers and not node.finalbody:
                print(f"Try at lineno {node.lineno} has no except or finally")
            self.generic_visit(node)
    V().visit(tree)

if __name__ == '__main__':
    import sys
    fn = sys.argv[1] if len(sys.argv) > 1 else 'services/embedding_service.py'
    find_bad_tries(fn)
