<?php
$e = row('SELECT * FROM events WHERE id = ?', [(int)get('id')]);
if (!$e || (!$e['visible'] && !user()['is_admin'])) { if (get('okno')) { http_response_code(404); exit; } flash('Tego eventu już nie ma.', 'err'); redirect(url('eventy')); }
if (get('okno')) { event_body($e); exit; }
page_top($e['name']); echo '<p><a href="' . url('eventy') . '">Wszystkie eventy</a></p>'; event_body($e); page_end();
