<x-screening-form step="confirm" title="Observasi pengukuran EWS">
    <x-screening-input name="visit_id" label="ID pemeriksaan" />
    <button type="submit" name="operation" value="read" class="btn sehati-btn-soft mb-3">Baca hasil dan revisi</button>
    @foreach([
        'resting'=>'Nadi diukur saat istirahat', 'suitable_pulse_profile'=>'Kondisi pengukuran nadi sesuai',
        'suitable_oxygen_profile'=>'Kondisi pengukuran oksigen sesuai', 'suitable_probe'=>'Probe terpasang sesuai',
        'suitable_temperature_profile'=>'Kondisi pengukuran suhu sesuai', 'suitable_temperature_method'=>'Metode suhu sesuai',
        'suitable_scale'=>'Timbangan sesuai', 'staff_concern'=>'Ada kekhawatiran dari pengamatan petugas',
        'urgent_observation'=>'Pengamatan memerlukan bantuan segera',
    ] as $key => $label)
        <x-screening-input :name="$key" :label="$label" :choices="['yes'=>'Ya','no'=>'Tidak']" />
    @endforeach
    <button type="submit" name="operation" value="save" class="btn sehati-btn-primary">Simpan observasi</button>
</x-screening-form>
