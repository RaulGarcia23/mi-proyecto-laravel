<table class="firmas">
    <tr>
        <td>V.º B.º El/La {{ $firmantes['cargo_preside'] ?? 'Presidente/a' }}</td>
        <td>El/La {{ $firmantes['cargo_secretario'] ?? 'Secretario/a' }}</td>
    </tr>
    <tr>
        <td class="hueco"></td>
        <td class="hueco"></td>
    </tr>
    <tr>
        <td class="firmante">Fdo.: {{ $firmantes['preside'] ?? '______________________' }}</td>
        <td class="firmante">Fdo.: {{ $firmantes['secretario'] ?? '______________________' }}</td>
    </tr>
</table>
