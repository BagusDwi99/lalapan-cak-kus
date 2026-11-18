{{--
    Satu baris komposisi: pilihan bahan baku, jumlah per porsi (dengan satuan dan terjemahannya),
    modal baris, dan tombol hapus.
    $i     = nomor urut baris (untuk nama isian komposisi[$i][...])
    $baris = isi baris, contoh ['bahan_baku_id' => 6, 'jumlah' => '0,15']
    Satuan, terjemahan satuan, modal baris, dan peringatan takaran diisi JavaScript di _form.blade.php.
    Satu baris komposisi = satu <tbody> berisi dua <tr>: isian, lalu peringatan takaran selebar tabel
    (tersembunyi jika takaran wajar).
--}}
<tbody class="baris-komposisi">
<tr class="baris-utama">
    <td class="kol-bahan">
        <label class="label-baris" for="bahan-{{ $i }}">Bahan baku</label>
        <select id="bahan-{{ $i }}" name="komposisi[{{ $i }}][bahan_baku_id]"
                class="form-select pilih-bahan @error("komposisi.$i.bahan_baku_id") is-invalid @enderror">
            <option value="">Pilih bahan baku</option>
            @foreach ($daftarBahan as $bahan)
                <option value="{{ $bahan['id'] }}" @selected(($baris['bahan_baku_id'] ?? null) == $bahan['id'])>{{ $bahan['nama'] }}</option>
            @endforeach
        </select>
        @error("komposisi.$i.bahan_baku_id")
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </td>
    <td class="kol-jumlah">
        <label class="label-baris" for="jumlah-{{ $i }}">Jumlah per porsi</label>
        {{-- Teks biasa (bukan type="number") supaya koma desimal "0,15" bisa diketik --}}
        <div class="input-group has-validation">
            <input type="text" id="jumlah-{{ $i }}" name="komposisi[{{ $i }}][jumlah]" value="{{ $baris['jumlah'] ?? '' }}"
                   inputmode="decimal" autocomplete="off" placeholder="contoh: 0,15"
                   class="form-control isi-jumlah @error("komposisi.$i.jumlah") is-invalid @enderror">
            <span class="input-group-text satuan-bahan">satuan</span>
            @error("komposisi.$i.jumlah")
                <div class="invalid-feedback">{{ $message }}</div>
            @enderror
        </div>
        {{-- Contoh "= 150 gram" untuk bahan bersatuan kg --}}
        <div class="form-text terjemahan-satuan"></div>
    </td>
    <td class="kol-modal">
        <span class="label-baris">Perkiraan modal</span>
        <span class="modal-baris">-</span>
    </td>
    <td class="kol-hapus">
        <button type="button" class="btn btn-outline-danger btn-sm tombol-hapus-baris">Hapus</button>
    </td>
</tr>
<tr class="baris-takaran" hidden>
    <td colspan="4"><div class="peringatan-takaran" role="status"></div></td>
</tr>
</tbody>
