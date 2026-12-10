const noCache = {
  "Cache-Control": "private, no-store",
  "Netlify-CDN-Cache-Control": "no-store",
};

function errorResponse(status, message) {
  return Response.json({ error: message }, { status, headers: noCache });
}

function copySessionCookies(upstream, outgoing) {
  for (const cookie of upstream.getSetCookie()) {
    const [pair, ...attributes] = cookie.split(";").map((part) => part.trim());
    if (pair.startsWith("PHPSESSID=")) {
      const lifetime = attributes.filter((part) => /^(expires|max-age)=/i.test(part));
      outgoing.append("Set-Cookie", [pair, ...lifetime, "Path=/", "Secure", "HttpOnly", "SameSite=Lax"].join("; "));
    }
  }
}

export default async function parkingApi(request) {
  if (request.method !== "GET" && request.method !== "POST") {
    return errorResponse(405, "Metode tidak didukung.");
  }

  const siteUrl = new URL(request.url);
  let apiUrl;
  try {
    apiUrl = new URL(process.env.SMART_PARKING_API_URL);
  } catch {
    return errorResponse(503, "Alamat API Smart Parking belum diatur di Netlify.");
  }
  if (apiUrl.protocol !== "https:" || apiUrl.origin === siteUrl.origin || apiUrl.username || apiUrl.password) {
    return errorResponse(503, "Isi SMART_PARKING_API_URL dengan alamat HTTPS api.php di hosting PHP.");
  }
  apiUrl.search = siteUrl.search;

  const headers = new Headers({ Accept: "application/json, text/csv" });
  const cookie = (request.headers.get("Cookie") ?? "").split(/;\s*/).find((part) => part.startsWith("PHPSESSID="));
  if (cookie) headers.set("Cookie", cookie);

  const csrf = request.headers.get("X-CSRF-Token");
  if (csrf) headers.set("X-CSRF-Token", csrf);
  if (request.method === "POST") headers.set("Content-Type", "application/json");

  try {
    const upstream = await fetch(apiUrl, {
      method: request.method,
      headers,
      body: request.method === "POST" ? await request.text() : undefined,
      redirect: "manual",
      signal: request.signal,
    });
    const type = (upstream.headers.get("Content-Type") ?? "").split(";")[0].trim().toLowerCase();
    const isCsv = upstream.ok && siteUrl.searchParams.get("action") === "csv" && type === "text/csv";
    if (type !== "application/json" && !isCsv) {
      await upstream.body?.cancel();
      return errorResponse(502, "Hosting PHP belum mengirim data parkir. Periksa alamat api.php dan konfigurasi hosting.");
    }

    const outgoing = new Headers(noCache);
    copySessionCookies(upstream.headers, outgoing);
    if (isCsv) {
      outgoing.set("Content-Type", upstream.headers.get("Content-Type"));
      const filename = upstream.headers.get("Content-Disposition");
      if (filename) outgoing.set("Content-Disposition", filename);
      return new Response(upstream.body, { status: upstream.status, headers: outgoing });
    }
    const data = await upstream.json();
    return Response.json(data, { status: upstream.status, headers: outgoing });
  } catch {
    return errorResponse(502, "Data dari hosting PHP belum bisa dimuat. Cek alamat API dan koneksi hosting.");
  }
}
