import sys,threading,http.server,subprocess,shutil,os,time,urllib.parse as U
D=os.path.dirname(os.path.abspath(__file__)); fin=threading.Event()
class H(http.server.SimpleHTTPRequestHandler):
    def __init__(s,*a): super().__init__(*a,directory=D)
    def log_message(s,*a): pass
    def do_POST(s):
        n=os.path.basename(U.parse_qs(U.urlparse(s.path).query)['n'][0]); b=s.rfile.read(int(s.headers['Content-Length'])); open(D+'/'+n,'wb').write(b); s.send_response(200); s.end_headers(); print(n,len(b),b[:600] if n=='error.txt' else ''); 
        if n in(sys.argv[2],'error.txt'): fin.set()
H.extensions_map={**H.extensions_map,'.js':'text/javascript'}
h=http.server.ThreadingHTTPServer(('127.0.0.1',8131),H); threading.Thread(target=h.serve_forever,daemon=True).start()
p=subprocess.Popen(['C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe','--headless=new','--use-angle=swiftshader','--enable-unsafe-swiftshader','--user-data-dir='+D+'/perfil','http://127.0.0.1:8131/'+sys.argv[1]],stdout=subprocess.DEVNULL,stderr=subprocess.DEVNULL)
print('ok' if fin.wait(100) else 'SIN RESPUESTA'); p.terminate(); p.wait(); time.sleep(1); shutil.rmtree(D+'/perfil',ignore_errors=True)
