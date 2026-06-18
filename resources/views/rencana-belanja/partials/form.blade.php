<div class="form-modern">
    <div class="form-section-title"><span>1</span> Akun & Sisa Anggaran</div>
    <div class="row g-3 mb-3">
        <div class="col-12">
            <label class="form-label">Akun / Sisa Anggaran <star>*</star></label>
            <select name="id_dana_sisa" id="id_dana_sisa" class="form-control" required>
                <option value="">-- Pilih akun anggaran --</option>
                @foreach(($list_dana_sisa ?? []) as $row)
                    <option value="{{ $row->value }}">{{ $row->text }}</option>
                @endforeach
            </select>
            <div class="form-text">Pastikan akun anggaran sesuai dengan kegiatan yang direncanakan.</div>
        </div>
    </div>

    <div class="form-section-title"><span>2</span> Informasi Kegiatan</div>
    <div class="row g-3 mb-3">
        <div class="col-12">
            <label class="form-label">Uraian Kegiatan <star>*</star></label>
            <textarea name="uraian_kegiatan" id="uraian_kegiatan" rows="3" class="form-control" placeholder="Jelaskan uraian kegiatan secara singkat dan jelas" required></textarea>
        </div>
    </div>

    <div class="form-section-title"><span>3</span> Rincian Volume & Harga</div>
    <div class="row g-3">
        <div class="col-md-3"><label class="form-label">Jumlah 1</label><input type="number" name="jumlah_1" id="jumlah_1" class="form-control" min="0" placeholder="Contoh: 10"></div>
        <div class="col-md-3"><label class="form-label">Satuan 1</label><input type="text" name="satuan_1" id="satuan_1" class="form-control" placeholder="orang"></div>
        <div class="col-md-3"><label class="form-label">Jumlah 2</label><input type="number" name="jumlah_2" id="jumlah_2" class="form-control" min="0" placeholder="Contoh: 2"></div>
        <div class="col-md-3"><label class="form-label">Satuan 2</label><input type="text" name="satuan_2" id="satuan_2" class="form-control" placeholder="hari"></div>
        <div class="col-md-3"><label class="form-label">Jumlah 3</label><input type="number" name="jumlah_3" id="jumlah_3" class="form-control" min="0" placeholder="Opsional"></div>
        <div class="col-md-3"><label class="form-label">Satuan 3</label><input type="text" name="satuan_3" id="satuan_3" class="form-control" placeholder="paket"></div>
        <div class="col-md-3"><label class="form-label">Jumlah 4</label><input type="number" name="jumlah_4" id="jumlah_4" class="form-control" min="0" placeholder="Opsional"></div>
        <div class="col-md-3"><label class="form-label">Satuan 4</label><input type="text" name="satuan_4" id="satuan_4" class="form-control" placeholder="bulan"></div>
        <div class="col-md-4"><label class="form-label">Volume</label><input type="number" name="vol" id="vol" class="form-control" min="0" placeholder="Otomatis jika kosong"></div>
        <div class="col-md-4"><label class="form-label">Satuan Volume</label><input type="text" name="sat" id="sat" class="form-control" placeholder="OH / paket / unit"></div>
        <div class="col-md-4"><label class="form-label">Harga Satuan <star>*</star></label><input type="text" name="harga_satuan" id="harga_satuan" class="form-control" placeholder="0" required></div>
        <div class="col-12">
            <div class="total-preview">
                <span>Preview Total Rencana</span>
                <strong class="preview-total">Rp 0</strong>
            </div>
        </div>
    </div>
</div>
