<x-input name="batas_bawah" label="Batas bawah (Rp)" type="number" inputmode="decimal" min="0" max="9999999999999.99" step=".01" :value="$rate?->batas_bawah" aria-describedby="tariff-bounds-help" required />
<x-input name="batas_atas" label="Batas atas (Rp)" type="number" inputmode="decimal" min="0" max="9999999999999.99" step=".01" :value="$rate?->batas_atas" aria-describedby="tariff-bounds-help" />
<x-input name="tarif" label="Tarif (%)" type="number" inputmode="decimal" min="0" max="100" step=".01" :value="$rate?->tarif" required />
