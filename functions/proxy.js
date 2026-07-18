// /functions/proxy.js

export async function onRequest(context) {
  // 1. Pagkuha sa target URL (pananglitan, gikan sa query parameter)
  const url = new URL(context.request.url);
  const targetUrl = url.searchParams.get("url"); 

  if (!targetUrl) {
    return new Response("Missing URL", { status: 400 });
  }

  // 2. Pag-fetch sa content (kini ang mopuli sa imong proxy.php)
  const response = await fetch(targetUrl, {
    method: context.request.method,
    headers: {
      "User-Agent": "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36",
      // I-add diri ang mga headers nga gikinahanglan sa stream source
    },
  });

  // 3. I-return ang response nga naay saktong CORS headers
  const newResponse = new Response(response.body, response);
  newResponse.headers.set("Access-Control-Allow-Origin", "*");
  return newResponse;
}
