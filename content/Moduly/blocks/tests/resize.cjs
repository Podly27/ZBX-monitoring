// Run with Playwright available via NODE_PATH; uses a real browser layout engine.
const {chromium} = require('playwright');
const fs = require('node:fs');
const assert = require('node:assert/strict');
(async () => {
    const browser = await chromium.launch({headless:true, args:['--no-sandbox']});
    try {
        const page = await browser.newPage();
        const css = fs.readFileSync(process.env.BLOCKS_CSS || __dirname+'/../assets/css/widget.css', 'utf8');
        const theme = process.env.ZABBIX_UI_ROOT
            ? fs.readFileSync(process.env.ZABBIX_UI_ROOT+'/assets/styles/blue-theme.css', 'utf8') : '';

        await page.setContent(`<style>body{margin:0}button{font-family:Arial}#widget{width:460px;height:280px}${theme}${css}</style>
            <div id="widget"><div class="blocks-wrap blocks-wrap-tiles blocks-wrap-single"><div class="blocks-grid blocks-single">
            <button class="blocks-tile"><div class="blocks-cell blocks-position-1" style="grid-row:1;grid-column:1/-1"><span style="font-size:36px">Severity Blocks</span></div>
            <div class="blocks-cell blocks-position-4" style="grid-row:2;grid-column:1/-1"><span style="font-size:60px">1</span></div>
            <div class="blocks-cell blocks-position-7" style="grid-row:3;grid-column:1/-1"><span style="font-size:28px">Average</span></div></button>
            </div></div></div>`);
        for (const [width,height] of [[460,400],[460,280],[460,250],[600,240],[300,280],[460,400]]) {
            await page.locator('#widget').evaluate((el,[w,h])=>{el.style.width=w+'px';el.style.height=h+'px';},[width,height]);
            const metrics = await page.evaluate(()=>{
                const wrap=document.querySelector('.blocks-wrap'), tile=document.querySelector('.blocks-tile');
                return {client:wrap.clientHeight,scroll:wrap.scrollHeight,
                    bottom:tile.getBoundingClientRect().bottom,limit:wrap.getBoundingClientRect().bottom};
            });
            assert(metrics.scroll <= metrics.client+1, `Unnecessary scrollbar at ${width}x${height}: ${JSON.stringify(metrics)}`);
            assert(metrics.bottom <= metrics.limit, 'Tile escapes widget');
        }
        // Group mode includes navigation and one or several rows of tiles.
        const tile = await page.locator('.blocks-tile').evaluate(el=>el.outerHTML);
        await page.locator('.blocks-wrap').evaluate((el,tile)=>{
            el.className='blocks-wrap blocks-wrap-tiles';
            el.innerHTML='<nav class="blocks-crumbs"><button>Home</button></nav><div class="blocks-grid">'+tile.repeat(6)+'</div>';
        },tile.replace('Severity Blocks','Apps'));
        for (const [width,height] of [[1600,260],[1600,400],[1000,520],[620,760],[1600,260]]) {
            await page.locator('#widget').evaluate((el,[w,h])=>{el.style.width=w+'px';el.style.height=h+'px';},[width,height]);
            const metrics=await page.locator('.blocks-wrap').evaluate(el=>({client:el.clientHeight,scroll:el.scrollHeight}));
            assert(metrics.scroll<=metrics.client+1, `Group scrollbar at ${width}x${height}: ${JSON.stringify(metrics)}`);
            const boxes=await page.locator('.blocks-tile').evaluateAll(tiles=>tiles.map(el=>({top:el.getBoundingClientRect().top,bottom:el.getBoundingClientRect().bottom,left:el.getBoundingClientRect().left})));
            for (let i=1;i<boxes.length;i++) {
                if (boxes[i].top>boxes[i-1].top+1) assert(boxes[i].top>=boxes[i-1].bottom, 'Tile rows must not overlap');
            }
        }
        // Real overflow remains accessible instead of clipping content.
        await page.locator('#widget').evaluate(el=>el.style.height='80px');
        assert(await page.locator('.blocks-wrap').evaluate(el=>el.scrollHeight>el.clientHeight), 'Oversized content must remain scrollable');
        console.log('Browser resize: no unnecessary scrollbar, tile fits height, real overflow stays accessible.');
    }
    finally {await browser.close();}
})().catch(error=>{console.error(error);process.exitCode=1;});
