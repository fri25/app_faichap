import base64,io,os
from PIL import Image
here=os.path.dirname(os.path.abspath(__file__))
im=Image.open(os.path.join(here,'images/logo-blanc.png')).convert('RGBA')
im.thumbnail((520,200));b=io.BytesIO();im.save(b,'PNG',optimize=True)
logo='data:image/png;base64,'+base64.b64encode(b.getvalue()).decode()
rd=lambda f:open(os.path.join(here,'src',f),encoding='utf-8').read()
js=f'const LOGO="{logo}";\n'+'\n'.join(rd(f) for f in ['data.js','core.js','views-admin.js','views-client.js','views-partner.js','views-system.js'])+'\nseed();render();\n'
html=f'''<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>FaiChap — Maquette interactive de la plateforme</title>
<style>{rd('style.css')}</style></head>
<body><div id="app"></div><div id="toasts"></div>
<script>{js}</script></body></html>'''
open(os.path.join(here,'index.html'),'w',encoding='utf-8').write(html)
print(len(html)//1024,'Ko')
