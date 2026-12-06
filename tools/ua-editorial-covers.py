#!/usr/bin/env python3
"""Original semantic editorial illustrations; no stock-photo guesses or external image service."""
import json, sys, os, io
import cairosvg
from pathlib import Path
from PIL import Image, ImageDraw, ImageFont, ImageFilter, features

if not features.check_feature("raqm"):
    raise RuntimeError("RAQM is required for correct Persian/Arabic shaping")
ROOT=Path(__file__).resolve().parents[1]
FONT_RTL=os.environ.get("UA_RTL_FONT","/usr/share/fonts/truetype/noto/NotoSansArabic-Bold.ttf")
FONT_LATIN="/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf"
FONT_REG="/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf"
PALETTES={
    "fact":("#F3F7FF","#DFEAFB","#224E93","#4287EC"),
    "opportunity":("#F1FAF7","#D9F0E7","#185F4E","#36AD86"),
    "notice":("#F5F7FB","#E3EAF5","#1C3454","#BE9449"),
    "urgent":("#FFF2F2","#FADDDD","#9C2838","#E16A74"),
    "important":("#FFF8EF","#FDE8CD","#935322","#E9A14D"),
    "calendar":("#F7F4FF","#E9E0FA","#594397","#9775DE"),
    "guide":("#F3F7FF","#E2E9FA","#304D88","#769BE9"),
    "living":("#EFFAF9","#D4EFEC","#17636A","#269B99"),
}
def font(path,size):
    return ImageFont.truetype(path,size,layout_engine=ImageFont.Layout.RAQM)

def illustration(motif,palette):
    bg,panel,ink,accent=palette
    im=Image.new("RGB",(470,495),panel)
    d=ImageDraw.Draw(im)
    def rect(box,fill,rad=20,outline=None,width=3):
        d.rounded_rectangle(box,rad,fill,outline,width)
    def line(points,fill=ink,width=7):
        d.line(points,fill,width,joint="curve")
    def ellipse(box,fill,outline=None,width=3):
        d.ellipse(box,fill,outline,width)
    def poly(points,fill,outline=None):
        d.polygon(points,fill,outline)
    def card(box,fill="#FFFFFF",rad=24):
        x,y,a,b=box
        rect((x+8,y+11,a+8,b+11),"#C0D0E1",rad)
        rect(box,fill,rad)
    def check(x,y,r=25):
        ellipse((x-r,y-r,x+r,y+r),accent)
        line([(x-10,y),(x-2,y+9),(x+13,y-10)],"#FFFFFF",5)
    def doc(x=110,y=70,w=220,h=320):
        card((x,y,x+w,y+h));rect((x+25,y+26,x+110,y+44),accent,8)
        for j,k in enumerate([w-52,w-75,w-62]):
            rect((x+25,y+85+j*37,x+25+k,y+96+j*37),"#C6D5E9",5)
    def pin(x,y):
        ellipse((x-42,y-48,x+42,y+36),accent)
        poly([(x-31,y+15),(x+31,y+15),(x,y+66)],accent)
        ellipse((x-15,y-21,x+15,y+9),"#FFFFFF")
    def calendar(x=95,y=100):
        card((x,y,x+285,y+260));rect((x,y,x+285,y+66),accent)
        for j in (45,240):rect((x+j,y-13,x+j+13,y+25),ink,6)
        for j in range(3):
            for k in range(4):
                rect((x+26+k*63,y+93+j*48,x+55+k*63,y+121+j*48),"#CEDCF0",6)
        rect((x+152,y+141,x+181,y+169),accent,6)
    def laptop():
        card((65,110,405,350),ink,19)
        rect((82,129,388,327),"#FFFFFF",8)
        poly([(65,350),(405,350),(446,385),(24,385)],"#A4BCD9")
        rect((185,354,285,365),ink,5)
    def cap(x,y):
        poly([(x-122,y),(x,y-55),(x+122,y),(x,y+55)],ink)
        poly([(x-75,y+26),(x+75,y+26),(x+63,y+84),(x,y+103),(x-63,y+84)],accent)
        line([(x+97,y+10),(x+97,y+75)],ink,5);ellipse((x+90,y+71,x+104,y+86),ink)
    # Soft decorative orbit, limited to the illustration area.
    for r in (300,365,430):
        ellipse((235-r//2,247-r//2,235+r//2,247+r//2),None,"#CFD9E8",2)
    if motif=="sim":
        card((78,52,265,430),ink,35);rect((91,74,252,403),"#FFFFFF",24)
        rect((141,85,202,95),ink,5)
        for y in (145,216,287):
            rect((109,y,234,y+49),"#E7EFFB",12);ellipse((121,y+11,147,y+37),accent);rect((158,y+14,219,y+23),"#A4B8D4",4)
            check(221,y+35,11)
        card((259,148,391,323),"#FFCF70",18)
        rect((280,185,369,270),"#F4AD45",13)
        for x in (310,339):line([(x,185),(x,270)],"#BD8535",3)
        for y in (214,241):line([(280,y),(369,y)],"#BD8535",3)
        ellipse((291,296,405,410),"#FFFFFF",ink,8)
        line([(385,391),(426,432)],ink,15);check(348,353,34)
    elif motif in ("address","permit","document","student","grades","graduation","results","insurance","consumer","scholarship"):
        doc(68,64,242,337)
        if motif=="address":
            poly([(235,242),(332,160),(429,242)],ink);rect((255,239,410,359),"#FFFFFF",12);rect((315,284,354,359),accent,5);pin(350,129)
        elif motif in ("permit","student"):
            card((225,204,430,345),ink,17);ellipse((244,228,303,287),"#DCE7F7");ellipse((260,235,286,261),accent);rect((251,266,296,284),accent,12)
            for y in (233,257,281):rect((318,y,408,y+10),"#DCE7F7",5)
            check(393,341,34)
        elif motif in ("graduation","scholarship"):cap(314,253);check(375,382,36)
        elif motif in ("grades","results"):
            card((222,192,426,373));for_dummy=0
            for i,h in enumerate([45,82,120]):rect((249+i*53,336-h,283+i*53,336),accent if i==2 else "#A9BDDB",6)
            check(386,374,30)
        elif motif=="insurance":
            poly([(331,169),(415,201),(403,316),(331,381),(259,316),(247,201)],accent)
            rect((314,221,348,323),"#FFFFFF",7);rect((280,255,382,289),"#FFFFFF",7)
        elif motif=="consumer":
            card((234,197,421,359));rect((255,220,400,244),accent,10)
            for y in (267,294):rect((255,y,390,y+12),"#C6D5E9",5)
            check(385,365,33)
        else:check(334,306,65)
    elif motif=="rent":
        poly([(44,215),(187,79),(330,215)],ink);rect((78,211,298,382),"#FFFFFF",15);rect((161,277,220,382),accent,8)
        for x in (100,235):rect((x,241,x+42,282),"#C2D5EC",8)
        for i in range(4):ellipse((277,320-i*28,422,375-i*28),"#EFB75D","#D09238",4)
    elif motif in ("medical","emergency"):
        if motif=="medical":calendar(62,102);ellipse((291,248,433,390),accent);rect((346,276,379,362),"#FFFFFF",7);rect((319,303,406,335),"#FFFFFF",7)
        else:
            card((103,96,367,365),accent,36)
            rect((209,127,260,334),"#FFFFFF",9);rect((132,205,338,256),"#FFFFFF",9)
            d.text((235,418),"112",font=font(FONT_LATIN,55),fill=ink,anchor="mm")
    elif motif=="exam":
        calendar(62,82);card((241,221,408,407));for_dummy=0
        for y in (246,280,314):check(264,y,11);rect((284,y-5,386,y+5),"#B8CBE4",5)
    elif motif in ("code","design","learning","career"):
        laptop()
        if motif=="code":
            line([(175,184),(127,225),(175,266)],accent,12);line([(295,184),(343,225),(295,266)],accent,12);line([(257,177),(216,277)],ink,10)
        elif motif=="design":
            ellipse((112,156,235,279),accent);rect((214,181,345,303),"#D9A9E8",12);poly([(264,152),(350,285),(184,285)],ink)
        elif motif=="career":
            rect((172,188,298,270),accent,12);rect((210,169,260,190),None,8,ink,6);line([(173,220),(297,220)],ink,5)
        else:cap(235,203)
        check(383,386,30)
    elif motif=="library":
        card((70,87,400,398),ink,20)
        for shelf in (217,360):
            rect((88,shelf,382,shelf+13),"#A7BAD4",4)
            x=102
            for i,w in enumerate((32,41,28,38,35,34,33)):
                h=75+((i*17)%33);rect((x,shelf-h,x+w,shelf-4),["#FFFFFF",accent,"#B4C9E6","#F1CA79"][i%4],4);x+=w+5
    elif motif=="transport":
        card((84,80,373,384),ink,45);rect((106,107,351,224),"#FFFFFF",18)
        line([(228,108),(228,224)],ink,5)
        ellipse((123,278,172,327),accent);ellipse((285,278,334,327),accent)
        line([(158,383),(112,438)],ink,12);line([(300,383),(346,438)],ink,12)
        rect((276,330,425,424),accent,16);rect((291,344,329,375),"#FFFFFF",5)
    elif motif in ("museum","theatre"):
        if motif=="museum":
            poly([(52,177),(235,67),(418,177)],ink);rect((72,180,398,206),accent,6)
            for x in (91,178,265,352):rect((x,208,x+35,365),"#FFFFFF",6)
            rect((61,365,410,388),ink,5);rect((45,388,425,410),accent,5)
        else:
            card((55,89,415,405),ink,16);rect((83,114,387,377),"#F9E9D3",6)
            poly([(83,114),(205,114),(142,316),(83,365)],accent);poly([(387,114),(265,114),(328,316),(387,365)],accent)
            ellipse((188,188,282,282),"#FFFFFF");line([(209,244),(235,261),(261,244)],ink,6)
    elif motif=="food":
        ellipse((62,84,408,430),"#FFFFFF","#B9CBE1",5);ellipse((105,127,365,387),"#EAC287")
        for x,y,c in [(158,181,"#84AE67"),(233,163,"#CE7046"),(278,248,"#84AE67"),(191,284,"#DB9762")]:ellipse((x-30,y-30,x+30,y+30),c)
    else:doc();check(346,338,48)
    return im

# Original vector identity, not a replacement symbol. Render only the repository-owned SVG.
LOGO=Image.open(io.BytesIO(cairosvg.svg2png(url=str(ROOT/"branding/uniatlas-header.svg"),output_width=181,output_height=63))).convert("RGBA")

def layout(key,meta,outdir):
    palette_key=meta["variant"]
    if palette_key in ("fact","guide") and meta.get("category") in ("living","health","transport","rights","residence"):
        palette_key="living"
    palette=PALETTES.get(palette_key,PALETTES["guide"]);bg,panel,ink,accent=palette
    rtl=meta["locale"] in ("fa","ar")
    motif=meta["motif"]
    # Three art directions, deterministic by topic, independent of language.
    # Related topics keep the same visual identity in all four languages.
    style=("studio" if motif in ("sim","code","design","transport","medical","emergency","exam","career")
           else "editorial" if motif in ("library","museum","theatre","food","learning","graduation","scholarship")
           else "paper")
    if meta["variant"] in ("notice","important","urgent"): style="bulletin"
    elif meta["variant"]=="opportunity": style="editorial"
    elif palette_key=="living" and motif!="sim": style="paper"
    image=Image.new("RGB",(1200,675),bg);d=ImageDraw.Draw(image)
    art=illustration(motif,palette)
    if style=="bulletin":
        # Formal masthead and compact illustrated panel, distinct from everyday guides.
        ix=42 if rtl else 715
        d.rounded_rectangle((ix,122,ix+442,586),28,fill=ink)
        art=art.resize((402,424),Image.Resampling.LANCZOS)
        mask=Image.new("L",art.size);ImageDraw.Draw(mask).rounded_rectangle((0,0,401,423),22,fill=255)
        image.paste(art,(ix+20,142),mask)
        tx=1144 if rtl else 55;tw=610
        d.rectangle((47,92,1153,98),fill=accent)
    elif style=="studio":
        # Crisp, full-height color block, softly rounded exterior and inset object.
        ix=35 if rtl else 660
        d.rounded_rectangle((ix,104,ix+505,605),34,fill=panel)
        art=art.resize((440,463),Image.Resampling.LANCZOS)
        mask=Image.new("L",art.size);ImageDraw.Draw(mask).rounded_rectangle((0,0,439,462),30,fill=255)
        image.paste(art,(ix+32,123),mask)
        tx=1144 if rtl else 55;tw=585
    elif style=="editorial":
        # Open white space with a tall illustrated circle rather than the usual card.
        ix=33 if rtl else 653
        art=art.resize((505,505),Image.Resampling.LANCZOS)
        mask=Image.new("L",art.size);ImageDraw.Draw(mask).ellipse((0,0,504,504),fill=255)
        image.paste(art,(ix,102),mask)
        d.arc((ix-6,96,ix+511,613),200,315,fill=accent,width=5)
        tx=1144 if rtl else 55;tw=565
    else:
        # Editorial document-style composition: layered panels and subtle offset shadow.
        ix=67 if rtl else 690
        d.rounded_rectangle((ix-18,135,ix+433,590),32,fill=panel)
        d.rounded_rectangle((ix+16,110,ix+463,565),32,fill="#FFFFFF")
        art=art.resize((409,431),Image.Resampling.LANCZOS)
        mask=Image.new("L",art.size);ImageDraw.Draw(mask).rounded_rectangle((0,0,408,430),26,fill=255)
        image.paste(art,(ix+20,121),mask)
        tx=1144 if rtl else 55;tw=565
    image.paste(LOGO,(47,25),LOGO)
    direction="rtl" if rtl else "ltr";anchor="ra" if rtl else "la";fpath=FONT_RTL if rtl else FONT_LATIN
    def lines_for(text,f,width):
        result=[];line=""
        for word in text.split():
            candidate=(line+" "+word).strip()
            if line and d.textlength(candidate,font=f,direction=direction)>width:result.append(line);line=word
            else:line=candidate
        if line:result.append(line)
        return result
    # Compact badge, only for content where its status matters.
    if meta["variant"] not in ("fact","guide"):
        lf=font(fpath,25);label=meta["label"]
        lw=int(d.textlength(label,font=lf,direction=direction))+34
        left=tx-lw if rtl else tx
        d.rounded_rectangle((left,131,left+lw,180),18,fill=panel)
        d.text((left+lw/2,155),label,font=lf,fill=ink,anchor="mm",direction=direction)
    title=meta["title"]
    # Explore word boundaries instead of greedy wrapping. Prefer balanced lines
    # and strongly penalize orphaned short words (including RTL question words).
    def balanced(text,f,width,limit):
        words=text.split()
        if not words:return []
        from functools import lru_cache
        @lru_cache(None)
        def best(start,remaining):
            if start==len(words):return (0,[])
            if remaining==0:return (float("inf"),[])
            winner=(float("inf"),[])
            for end in range(start+1,len(words)+1):
                part=" ".join(words[start:end])
                used=d.textlength(part,font=f,direction=direction)
                if used>width:break
                cost,rest=best(end,remaining-1)
                if cost==float("inf"):continue
                ragged=((width-used)/width)**2
                orphan=3 if end-start==1 and len(words)>1 and used<width*.48 else 0
                score=cost+ragged+orphan+.12
                if score<winner[0]:winner=(score,[part]+rest)
            return winner
        return best(0,limit)[1]
    chosen=None
    for size in range(76,31,-2):
        tf=font(fpath,size);lines=balanced(title,tf,tw,3)
        lh=int(size*1.29)
        if not lines or len(lines)*lh>300:continue
        if any(len(line.split())==1 and d.textlength(line,font=tf,direction=direction)<tw*.48 for line in lines) and len(title.split())>1:
            if chosen is None:chosen=(size,tf,lines,lh)
            continue
        chosen=(size,tf,lines,lh);break
    if chosen is None:
        for size in range(48,23,-2):
            tf=font(fpath,size);lines=balanced(title,tf,tw,4);lh=int(size*1.29)
            if lines and len(lines)*lh<=300:
                chosen=(size,tf,lines,lh);break
    if chosen is None:raise RuntimeError("Title cannot fit: "+key)
    size,tf,lines,lh=chosen
    top=(360 if meta["variant"] not in ("fact","guide") else 328)-(len(lines)*lh)//2
    for i,line in enumerate(lines):
        d.text((tx,top+i*lh),line,font=tf,fill="#152D4B",anchor=anchor,direction=direction)
    # Human-readable context from actual official provider; caption retains the full source.
    source=meta.get("source","")
    sf=font(fpath,25)
    sy=max(512,top+len(lines)*lh+24)
    for i,line in enumerate(lines_for(source,sf,tw)[:2]):
        d.text((tx,sy+i*34),line,font=sf,fill=ink,anchor=anchor,direction=direction)
    # Brand mark is sufficient; keep footer quiet and remove repeated Student Guide tagline.
    d.rounded_rectangle((50,637,1150,641),2,fill=accent)
    outdir.mkdir(parents=True,exist_ok=True)
    image.save(outdir/(key+".jpg"),"JPEG",quality=89,optimize=True,subsampling=0)

def main():
    data=json.load(sys.stdin);out=Path(sys.argv[1])
    for key,meta in data.items():layout(key,meta,out)
    print("Rendered",len(data),"semantic editorial covers with RAQM")
if __name__=="__main__":main()
