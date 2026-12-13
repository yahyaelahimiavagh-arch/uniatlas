from pathlib import Path
import re
s=(Path(__file__).resolve().parents[1]/'public/admin.php').read_text()
for target in ['studio-overview','studio-notices','studio-telegram','studio-articles','studio-reviews','studio-source-page','studio-import','studio-map','studio-covers']:
    assert s.count('id="'+target+'"')==1,target
    assert re.search(r"\['[^']+','"+target+r"','",s),target
for target in ['notice-review','telegram-bot','telegram-notices','production-routing','cover-studio','map-reference','content-import']:
    assert 'id="'+target+'"' in s,target
    assert 'admin.php#'+target in s,target
assert '.studio-page:has(:target)' in s and '.studio-page:target' in s
assert s.count('class="studio-back"')==8
assert s.count('studioRenderNoticeReview($root);')==1
assert s.count('studioRenderProduction($root);')==1
assert s.count('studioRenderBot($root);')==1
assert s.count('studioRenderNotices($root);')==1
assert s.count('studioRenderCovers($root);')==1
assert s.count('studioRenderEditor($db,$categories);')==1
assert s.count('studioRenderReview($db);')==1
assert "default-src 'none'" in s and "script-src" not in s
print('Studio category navigation and legacy routes verified')
