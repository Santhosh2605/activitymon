<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>NetOps Maintenance</title>
    <style>
        *{box-sizing:border-box}
        body{margin:0;background:#f5f7fa;color:#203048;font:14px system-ui,sans-serif}
        .shell{display:flex;min-height:100vh}
        aside{position:sticky;top:0;align-self:flex-start;width:230px;height:100vh;overflow-y:auto;background:#142237;color:#bdc9d8;padding:20px 12px;flex-shrink:0;transition:width .2s ease}
        .sidebar-top{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:30px;padding:0 4px}
        aside h2{color:white;font-size:17px;margin:0;white-space:nowrap;overflow:hidden}
        .sidebar-toggle{width:36px;height:36px;display:grid;place-items:center;padding:0;background:#293c57;border:0;color:white;flex-shrink:0}
        .sidebar-toggle:hover{background:#354b6a}
        .sidebar-toggle svg{width:18px;height:18px}
        .sidebar-nav{display:grid;gap:5px}
        aside a{display:flex;align-items:center;gap:12px;color:#bdc9d8;text-decoration:none;padding:12px;border-radius:7px;white-space:nowrap;overflow:hidden}
        aside a:hover,aside a.active{background:#293c57;color:white}
        .nav-icon{width:20px;flex:0 0 20px;text-align:center;font-size:16px}
        .nav-label{overflow:hidden;text-overflow:ellipsis}
        main{flex:1;min-width:0}
        header{background:white;border-bottom:1px solid #e5eaf0;padding:18px 36px;display:flex;justify-content:space-between;align-items:center;gap:16px}
        .header-brand{display:flex;align-items:center;gap:10px;min-width:0}
        .brand-mark{width:38px;height:38px;display:grid;place-items:center;flex:0 0 38px;border-radius:10px;background:#315fc4;color:white}
        .brand-mark svg{width:23px;height:23px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .brand-copy{display:grid;gap:2px}
        .brand-copy strong{color:#203048;font-size:16px;line-height:1.1}
        .brand-caption{color:#718096;font-size:10px;font-weight:700;letter-spacing:.09em}
        article{padding:34px;max-width:1500px;margin:auto}
        h1{font-size:25px;margin:0 0 8px}
        h2{font-size:17px}
        p{color:#718096}
        .head{display:flex;justify-content:space-between;align-items:center;margin-bottom:24px}
        .cards{display:grid;grid-template-columns:repeat(3,1fr);gap:16px;margin-bottom:24px}
        .card{padding:20px;border-radius:10px;background:#eef1f5;border:1px solid #e3e7ed}
        .card.amber{background:#ffe39a;border-color:#f5c752}
        .card.red{background:#ffb3ad;border-color:#f28a82}
        .card strong{display:block;font-size:30px;margin-top:12px}
        .card small{display:block;margin-top:5px}
        .panel{background:white;border:1px solid #e3e8ef;border-radius:10px;margin-bottom:20px;padding:22px}
        .scroll{overflow:auto}
        table{border-collapse:collapse;width:100%;table-layout:fixed;white-space:normal}
        th,td{text-align:left;border-bottom:1px solid #edf0f4;padding:12px;font-size:12px;overflow-wrap:anywhere}
        th{color:#788697;text-transform:uppercase;font-size:10px;letter-spacing:.05em}
        a{color:#315fc4}
        button,.button{border:1px solid #d6dee8;background:white;color:#344255;border-radius:6px;padding:9px 12px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-block}
        button.primary,.button.primary{background:#315fc4;border-color:#315fc4;color:white}
        button.danger{color:#b42318}
        .actions{display:flex;gap:5px;flex-wrap:wrap}
        .actions button,.actions a{padding:6px}
        .actions .icon-button{width:36px;height:36px;padding:8px;display:inline-flex;align-items:center;justify-content:center;flex:0 0 auto}
        .icon-button svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
        .icon-button.complete-icon{color:#16804a}
        .icon-button.cancel-icon,.icon-button.danger-icon{color:#b42318}
        .actions form{display:inline-flex}
        .grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}
        label{display:block;font-size:12px;font-weight:650;color:#536174;margin-bottom:6px}
        input,select,textarea{width:100%;border:1px solid #d7dfe8;border-radius:6px;padding:10px;font:inherit}
        textarea{min-height:90px}
        .full{grid-column:1/-1}
        .alert{padding:12px;border-radius:7px;background:#eaf8f0;margin-bottom:16px}
        .error{background:#fff0ef;color:#a31d18}
        .badge{background:#f0f3f7;border-radius:20px;padding:4px 8px;font-size:11px}
        .soon{background:#ffe39a}
        .urgent{background:#ffb3ad}
        dialog{border:0;border-radius:10px;box-shadow:0 20px 70px #0004;width:min(640px,95vw);max-height:90vh;padding:24px}
        dialog::backdrop{background:#10182880}
        .foot{display:flex;gap:8px;justify-content:flex-end;margin-top:20px}
        .hint{font-size:12px;color:#788697}
        form.inline{display:inline}
        .logout{border:0;padding:4px;color:#61718a}
        .shell.sidebar-collapsed aside{width:72px}
        .shell.sidebar-collapsed .sidebar-top{justify-content:center;padding:0}
        .shell.sidebar-collapsed aside h2,.shell.sidebar-collapsed .nav-label{display:none}
        .shell.sidebar-collapsed aside a{justify-content:center;padding:12px 8px}
        .shell.sidebar-collapsed .sidebar-toggle{transform:rotate(180deg)}
        html.sidebar-start-collapsed .shell aside{width:72px}
        html.sidebar-start-collapsed .shell .sidebar-top{justify-content:center;padding:0}
        html.sidebar-start-collapsed .shell aside h2,html.sidebar-start-collapsed .shell .nav-label{display:none}
        html.sidebar-start-collapsed .shell aside a{justify-content:center;padding:12px 8px}
        html.sidebar-start-collapsed .shell .sidebar-toggle{transform:rotate(180deg)}
        .sidebar-toggle:focus-visible,aside a:focus-visible{outline:2px solid #9dbaff;outline-offset:2px}
        @media(max-width:750px){
            aside{width:72px;padding:15px 8px}
            .sidebar-top{justify-content:center;padding:0}
            aside h2,.nav-label{display:none}
            aside a{justify-content:center;padding:12px 8px}
            article{padding:20px 12px}
            header{padding:15px}
            header{gap:8px}
            .brand-mark{width:34px;height:34px;flex-basis:34px}
            .brand-copy strong{font-size:14px}
            .brand-caption{display:none}
            .cards{grid-template-columns:1fr}
            .grid{grid-template-columns:1fr}
            .full{grid-column:auto}
            table{min-width:780px;table-layout:auto;white-space:nowrap}
            th,td{overflow-wrap:normal}
            .actions{flex-wrap:nowrap}
            .shell.sidebar-expanded aside{width:230px}
            .shell.sidebar-expanded .sidebar-top{justify-content:space-between;padding:0 4px}
            .shell.sidebar-expanded aside h2,.shell.sidebar-expanded .nav-label{display:block}
            .shell.sidebar-expanded aside a{justify-content:flex-start}
        }
        @media(prefers-reduced-motion:reduce){aside{transition:none}}
    </style>
    <script>
        (() => {
            try {
                const preference = localStorage.getItem('netops-sidebar');
                if (preference === 'collapsed' || (preference === null && window.matchMedia('(max-width: 750px)').matches)) {
                    document.documentElement.classList.add('sidebar-start-collapsed');
                }
            } catch (error) {}
        })();
    </script>
</head>
<body>
    <div class="shell" id="app-shell">
        <aside aria-label="Main navigation">
            <div class="sidebar-top">
                <h2>NetOps</h2>
                <button class="sidebar-toggle" id="sidebar-toggle" type="button" aria-label="Collapse sidebar" aria-expanded="true" aria-controls="sidebar-navigation" title="Collapse sidebar">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m14.5 5-7 7 7 7" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </div>
            <nav class="sidebar-nav" id="sidebar-navigation" aria-label="Main navigation links">
                <a href="/" class="{{ request()->is('/')?'active':'' }}" aria-label="Home" title="Home"><span class="nav-icon" aria-hidden="true">⌂</span><span class="nav-label">Home</span></a>
                <a href="/history" class="{{ request()->is('history*')?'active':'' }}" aria-label="History" title="History"><span class="nav-icon" aria-hidden="true">◷</span><span class="nav-label">History</span></a>
                @if(auth()->user()->role==='administrator')
                    <a href="/administration" class="{{ request()->is('administration*')?'active':'' }}" aria-label="Administration" title="Administration"><span class="nav-icon" aria-hidden="true">⚙</span><span class="nav-label">Administration</span></a>
                @endif
            </nav>
        </aside>
        <main>
            <header>
                <div class="header-brand" aria-label="NetOps Maintenance Console">
                    <span class="brand-mark" aria-hidden="true"><svg viewBox="0 0 24 24"><path d="m7 7 10 10M17 7 7 17"/><circle cx="7" cy="7" r="3"/><circle cx="17" cy="7" r="3"/><circle cx="7" cy="17" r="3"/><circle cx="17" cy="17" r="3"/></svg></span>
                    <span class="brand-copy"><strong>NetOps</strong><span class="brand-caption">MAINTENANCE CONSOLE</span></span>
                </div>
                <div>{{ auth()->user()->name }} · {{ ucfirst(auth()->user()->role) }} <form class="inline" method="post" action="/logout">@csrf<button class="logout">Sign out</button></form></div>
            </header>
            <article>
                @if(session('success'))<div class="alert">{{ session('success') }}</div>@endif
                @if($errors->any())<div class="alert error"><strong>Please correct the following:</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                @yield('content')
            </article>
        </main>
    </div>
    <script>
        (() => {
            const shell = document.getElementById('app-shell');
            const toggle = document.getElementById('sidebar-toggle');
            const initialCollapsed = document.documentElement.classList.contains('sidebar-start-collapsed');
            let collapsed = initialCollapsed;

            function setCollapsed(value, persist = true) {
                collapsed = value;
                shell.classList.toggle('sidebar-collapsed', collapsed);
                shell.classList.toggle('sidebar-expanded', !collapsed);
                toggle.setAttribute('aria-expanded', String(!collapsed));
                const label = collapsed ? 'Expand sidebar' : 'Collapse sidebar';
                toggle.setAttribute('aria-label', label);
                toggle.title = label;
                if (persist) {
                    try {
                        localStorage.setItem('netops-sidebar', collapsed ? 'collapsed' : 'expanded');
                    } catch (error) {}
                }
            }

            document.documentElement.classList.remove('sidebar-start-collapsed');
            setCollapsed(collapsed, false);
            toggle.addEventListener('click', () => setCollapsed(!collapsed));
        })();
    </script>
</body>
</html>
