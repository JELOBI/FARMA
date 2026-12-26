<select name="stala" class="form-select" style="width: auto;" aria-label="Štala" onchange="this.form.submit()">
    <option value="">Sve štale</option>
    @foreach($stale as $s)
        <option value="{{ $s->id_stala }}" @selected($stala === $s->id_stala)>{{ $s->naziv }}</option>
    @endforeach
</select>
