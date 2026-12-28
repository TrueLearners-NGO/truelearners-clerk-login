from pathlib import Path
from zipfile import ZipFile,ZIP_DEFLATED
r=Path(__file__).resolve().parent.parent
out=r/'dist';out.mkdir(exist_ok=True)
with ZipFile(out/'local-tlentry-2026122800.zip','w',ZIP_DEFLATED) as z:
 z.writestr('tlentry/',b'')
 for p in sorted((r/'local_tlentry').rglob('*')):
  name='tlentry/'+p.relative_to(r/'local_tlentry').as_posix()
  if p.is_dir():z.writestr(name+'/',b'')
  elif p.is_file():z.write(p,name)
with ZipFile(out/'local-tlentry-2026122800.zip') as z:assert z.testzip() is None
