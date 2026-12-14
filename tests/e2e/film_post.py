"""Caption drawing helpers (and an optional zoom pass) for the filmed test cases."""
import json, os
from PIL import Image, ImageDraw, ImageFont
W,H=1920,1080
LOG=json.load(open('video-frames/log.json'))
F='node_modules/@fontsource'  # npm i @fontsource/inter
import subprocess
def ttf(name):  # convert woff2 -> ttf once via fontTools
    out=f'{name}.ttf'
    if not os.path.exists(out):
        from fontTools.ttLib import TTFont
        f=TTFont(f'{F}/{name.split("-")[0]}/files/{name}.woff2'); f.flavor=None; f.save(out)
    return out
f_title=ImageFont.truetype(ttf('inter-latin-600-normal'),30)
f_step=ImageFont.truetype(ttf('inter-latin-400-normal'),26)
f_id=ImageFont.truetype(ttf('inter-latin-700-normal'),24)
f_st=ImageFont.truetype(ttf('inter-latin-700-normal'),24)
SRC='video-frames'; OUT='video-zoom'; os.makedirs(OUT,exist_ok=True)
files=sorted(f for f in os.listdir(SRC) if f.endswith('.jpg'))
assert len(files)==len(LOG),(len(files),len(LOG))
# camera: target zoom 1.35 while active, else 1.0; smooth
z=1.0; cx,cy=W/2,H/2; prev_src=None; prev_out=None
def caption(img,c):
    if not c: return
    d=ImageDraw.Draw(img,'RGBA')
    x0,y0,x1,y1=40,H-112,W-40,H-36
    d.rounded_rectangle((x0,y0,x1,y1),22,fill=(21,42,74,240))
    d.rounded_rectangle((x0+18,y0+18,x0+130,y1-18),12,fill=(242,179,61,255))
    d.text((x0+74,(y0+y1)/2),c['id'],font=f_id,fill=(21,42,74),anchor='mm')
    d.text((x0+152,(y0+y1)/2),c['title'],font=f_title,fill=(251,248,241),anchor='lm')
    tw=d.textlength(c['title'],font=f_title)
    st=c['status'] or 'RUNNING'
    col={'PASS':(63,178,127),'FAIL':(229,83,75)}.get(st,(160,180,210))
    sw=d.textlength(st,font=f_st)+44
    room=x1-30-sw-(x0+152+tw+30)
    step=c['step'] or ''
    if step and room>60:
        while d.textlength('· '+step,font=f_step)>room and len(step)>4: step=step[:-2]
        if step!=(c['step'] or ''): step=step.rstrip()+'…'
        d.text((x0+152+tw+20,(y0+y1)/2),'· '+step,font=f_step,fill=(190,204,226),anchor='lm')
    d.rounded_rectangle((x1-24-sw,y0+18,x1-24,y1-18),19,fill=col+(255,))
    d.text((x1-24-sw/2,(y0+y1)/2),st,font=f_st,fill=(255,255,255),anchor='mm')
if __name__=='__main__':
    for i,(fn,L) in enumerate(zip(files,LOG)):
        src=os.path.realpath(os.path.join(SRC,fn))
        tz=1.0 if L['m'] else (1.32 if L['act'] else 1.0)
        z+= (tz-z)*0.06
        px,py=L['c'][0]*1.5,L['c'][1]*1.5
        tx=px if tz>1 else W/2; ty=py if tz>1 else H/2
        cx+=(tx-cx)*0.08; cy+=(ty-cy)*0.08
        key=(src,round(z,3),round(cx),round(cy),json.dumps(L['cap']))
        out=os.path.join(OUT,fn)
        if key==prev_src:
            os.link(prev_out,out); continue
        img=Image.open(src).convert('RGB')
        if z>1.001:
            cw,ch=W/z,H/z
            l=min(max(cx-cw/2,0),W-cw); t=min(max(cy-ch/2,0),H-ch)
            img=img.resize((W,H),Image.BICUBIC,box=(l,t,l+cw,t+ch))
        caption(img,L['cap'])
        img.save(out,quality=92)
        prev_src=key; prev_out=out
    print('done',len(files))
    