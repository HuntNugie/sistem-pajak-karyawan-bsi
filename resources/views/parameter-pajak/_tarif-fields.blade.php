<x-input name="batas_bawah" label="Batas bawah (Rp)" type="number" min="0" step=".01" :value="$rate->batas_bawah ?? null" required />
<x-input name="batas_atas" label="Batas atas (Rp)" type="number" min="0" step=".01" :value="$rate->batas_atas ?? null" />
<x-input name="tarif" label="Tarif (%)" type="number" min="0" max="100" step=".01" :value="$rate->tarif ?? null" required />
