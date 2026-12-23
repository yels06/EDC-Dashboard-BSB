<div class="identity">
    <div class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
    <div><b>{{ auth()->user()->name }}</b><small>{{ auth()->user()->getRoleNames()->first() }}</small></div>
</div>
