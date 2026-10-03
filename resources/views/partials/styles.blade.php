<style>
    :root { --bg:#f4f5f7; --card:#fff; --text:#1f2937; --muted:#6b7280; --primary:#4f46e5; --danger:#dc2626; --ok:#16a34a; }
    * { box-sizing: border-box; }
    body { margin:0; font-family: system-ui, sans-serif; background:var(--bg); color:var(--text); }
    .card { background:var(--card); border-radius:10px; padding:28px; box-shadow:0 1px 4px rgba(0,0,0,.08); }
    .center { min-height:100vh; display:grid; place-items:center; padding:16px; }
    .auth-card { width:100%; max-width:400px; }
    h1 { margin:0 0 16px; font-size:1.4rem; }
    label { display:block; margin:12px 0 4px; font-size:.9rem; }
    input[type=text], input[type=email], input[type=password] { width:100%; padding:10px; border:1px solid #d1d5db; border-radius:6px; }
    .btn { display:inline-block; width:100%; margin-top:18px; padding:10px; background:var(--primary); color:#fff; border:0; border-radius:6px; cursor:pointer; font-size:1rem; text-align:center; text-decoration:none; }
    .btn-link { background:none; border:0; color:var(--primary); cursor:pointer; padding:0; font-size:.95rem; }
    .error { color:var(--danger); font-size:.85rem; margin-top:4px; }
    .status { color:var(--ok); margin-bottom:12px; font-size:.9rem; }
    .muted { color:var(--muted); font-size:.9rem; }
    .links { margin-top:16px; display:flex; justify-content:space-between; }
    a { color:var(--primary); }
    .nav { background:var(--card); padding:12px 24px; display:flex; justify-content:space-between; align-items:center; box-shadow:0 1px 3px rgba(0,0,0,.06); }
    .badge { background:#eef2ff; color:var(--primary); padding:2px 8px; border-radius:999px; font-size:.8rem; margin-left:8px; }
    .container { max-width:960px; margin:24px auto; padding:0 16px; }
    .radio-row { display:flex; gap:16px; margin-top:4px; }
    .radio-row label { margin:0; display:flex; gap:6px; align-items:center; }
</style>