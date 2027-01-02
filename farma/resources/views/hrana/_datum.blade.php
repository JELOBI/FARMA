<label for="datum" class="form-label small text-muted mb-1">Datum</label>
<input type="date" name="datum" id="datum" class="form-control polje-veliko" required
       value="{{ old('datum', today()->toDateString()) }}" min="{{ config('farma.hrana_pocetak') }}" max="{{ today()->toDateString() }}">
