<div class="field">
    <label for="title">Judul Barang</label>
    <input id="title" type="text" name="title" value="{{ old('title', $auction->title ?? '') }}" required maxlength="150">
</div>
<div class="field">
    <label for="description">Deskripsi & Kondisi Makanan</label>
    <textarea id="description" name="description" rows="4" required maxlength="2000">{{ old('description', $auction->description ?? '') }}</textarea>
</div>
<div class="u35">
    <div class="field">
        <label for="category">Kategori</label>
        <select id="category" name="category" required>
            @foreach ($categories as $category)
                <option value="{{ $category }}" @selected(old('category', $auction->category ?? '') === $category)>{{ $category }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="quantity">Jumlah / Porsi</label>
        <input id="quantity" type="text" name="quantity" value="{{ old('quantity', $auction->quantity ?? '') }}" required maxlength="80" placeholder="Contoh: 5 kotak">
    </div>
</div>
<div class="u35">
    <div class="field">
        <label for="starting_price">Harga Awal (Rp)</label>
        <input id="starting_price" type="number" name="starting_price" min="1000" value="{{ old('starting_price', $auction->starting_price ?? 10000) }}" required>
    </div>
    <div class="field">
        <label for="min_increment">Kenaikan Bid Minimal (Rp)</label>
        <input id="min_increment" type="number" name="min_increment" min="500" value="{{ old('min_increment', $auction->min_increment ?? 2000) }}" required>
    </div>
</div>
<div class="u35">
    <div class="field">
        <label for="ends_at">Batas Akhir Lelang</label>
        <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', isset($auction) ? $auction->ends_at->format('Y-m-d\TH:i') : now()->addHours(3)->format('Y-m-d\TH:i')) }}" required>
    </div>
    <div class="field">
        <label for="expires_at">Batas Layak Konsumsi</label>
        <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at', isset($auction) ? $auction->expires_at->format('Y-m-d\TH:i') : now()->addHours(12)->format('Y-m-d\TH:i')) }}" required>
    </div>
</div>
