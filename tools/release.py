"""Ejecutar en la raíz Git de ChellSocial. Requiere Git, OpenSSL y Python 3.9+."""
import argparse, subprocess, json, hashlib, zipfile, re, tempfile
from pathlib import Path
def git(*args):
    return subprocess.check_output(['git', *args])
def stop(msg):
    raise SystemExit(msg)
def digest(data):
    return hashlib.sha256(data.replace(b'\r\n',b'\n').rstrip(b' \r\n\t\x00\x0b')).hexdigest()
parser=argparse.ArgumentParser()
parser.add_argument('base',help='Etiqueta o commit instalado')
parser.add_argument('key',type=Path,help='Clave RSA privada, fuera del proyecto')
parser.add_argument('notes',nargs='+')
a=parser.parse_args()
root=Path(git('rev-parse','--show-toplevel').decode().strip()).resolve()
if root!=Path.cwd().resolve() or git('status','--porcelain'):stop('Ejecuta en la raíz con Git limpio.')
if root in a.key.resolve().parents:stop('Mantén la clave fuera del repositorio.')
base=git('rev-parse','--verify','--end-of-options',a.base+'^{commit}').decode().strip()
head=git('rev-parse','HEAD').decode().strip()
def version(commit):
    src=git('show',commit+':app/Services/ReleaseLibrary.php').decode()
    return re.search(r"const VERSION = '(\d+(?:\.\d+){1,3})';",src)[1]
old,new=map(version,[base,head])
if tuple(map(int,new.split('.')))<=tuple(map(int,old.split('.'))):stop('Actualiza VERSION antes de crear el commit.')
if len(a.notes)>11 or any(len(n)>220 for n in a.notes):stop('Máximo 11 notas de 220 caracteres.')
info={'from':old,'version':new,'notes':a.notes+['Git · '+head[:12]]}
manifest={}
files={}
for line in git('diff','--no-renames','--name-status',base,head).decode().splitlines():
    op,path=line.split('\t')
    if op not in ('A','M') or not re.fullmatch(r'(app|routes|resources/views|tests)/[A-Za-z0-9_./-]+\.php',path) or '..' in path or Path(path).is_symlink():
        stop('Requiere despliegue manual por cambio incompatible en '+path)
    raw=git('show',head+':'+path)
    before=digest(git('show',base+':'+path)) if op=='M' else None
    if before!=digest(raw):
        files[path]=raw
        manifest[path]=[before,digest(raw)]
if not 1<=len(files)<=250 or max(map(len,files.values()))>4194304 or sum(map(len,files.values()))>32000000:stop('Revisa tamaño y número de archivos.')
installer=Path(__file__).with_name('installer.txt').read_text(encoding='utf8').replace('@@INFO@@',json.dumps(info)).replace('@@BACKUP@@',new)
out=Path('ChellSocial-'+new+'.zip')
sig=out.with_suffix('.zip.sig')
if out.exists() or sig.exists():stop('Ya existe una salida para esa versión.')
with tempfile.TemporaryDirectory() as d:
    tmp=Path(d)/out.name
    with zipfile.ZipFile(tmp,'w',zipfile.ZIP_DEFLATED) as z:
        z.writestr('ChellSiguiente/manifest.json',json.dumps(manifest))
        z.writestr('ChellSiguiente/instalar.php',installer)
        for path,data in files.items():z.writestr('ChellSiguiente/archivos/'+path,data)
    if tmp.stat().st_size>16777216:stop('ZIP superior a 16 MB.')
    signature=subprocess.check_output(['openssl','dgst','-sha256','-sign',str(a.key),str(tmp)])
    out.write_bytes(tmp.read_bytes())
    sig.write_bytes(signature)
print(out,sig,len(files),'archivos')
