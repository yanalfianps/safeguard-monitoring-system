<script type="text/php">
    if (isset($pdf)) {
        $font = $fontMetrics->get_font("DejaVu Sans", "normal");
        $size = 7.5;
        $color = array(0.39, 0.45, 0.55);
        $y = $pdf->get_height() - 26;
        $pdf->page_text(32, $y, "Safe Guard Monitoring System - HSSE Manajemen", $font, $size, $color);
        $pdf->page_text($pdf->get_width() - 108, $y, "Halaman {PAGE_NUM} dari {PAGE_COUNT}", $font, $size, $color);
    }
</script>
