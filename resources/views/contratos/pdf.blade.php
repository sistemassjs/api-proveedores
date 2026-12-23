<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Contrato {{ $doc['folio'] }}</title>
    <style>
        @page {
            size: a4 portrait;
            margin: 0;
        }

        html, body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 9pt;
            color: #1e293b;
            background: #ffffff;
            line-height: 1.35;
            margin: 0;
            padding: 0;
        }

        table.marco {
            width: 100%;
            border-collapse: collapse;
        }

        table.marco > thead {
            display: table-header-group;
        }

        table.marco > tfoot {
            display: table-footer-group;
        }

        table.marco > thead td,
        table.marco > tfoot td {
            padding: 0;
            border: 0;
            font-size: 0;
            line-height: 0;
        }

        .marco-espacio {
            height: 25mm;
            line-height: 25mm;
            font-size: 0;
        }

        table.marco > tbody > tr > td.marco-cuerpo {
            padding: 0 25mm;
            border: 0;
            vertical-align: top;
        }

        table {
            border-collapse: collapse;
        }

        .header {
            width: 100%;
            page-break-inside: avoid;
        }

        .header td {
            vertical-align: top;
            padding: 0;
        }

        .logo-cell {
            width: 18%;
            padding-right: 4mm;
        }

        .logo-box,
        .logo-box img {
            width: 24mm;
            height: 24mm;
        }

        .logo-fallback {
            width: 24mm;
            height: 24mm;
            background: #3498db;
            color: #ffffff;
            font-size: 14pt;
            font-weight: 700;
            text-align: center;
            line-height: 24mm;
        }

        .emisor-cell {
            width: 52%;
            padding-right: 4mm;
        }

        .emisor-name {
            font-size: 11pt;
            font-weight: 700;
            color: #111827;
            text-transform: uppercase;
            margin: 0 0 1mm;
        }

        .emisor-line {
            font-size: 8pt;
            color: #334155;
            margin: 0 0 0.4mm;
        }

        .folio-cell {
            width: 30%;
            text-align: right;
        }

        .folio-label {
            font-size: 8pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #3498db;
            margin: 0 0 1mm;
        }

        .folio-number {
            font-size: 16pt;
            font-weight: 700;
            color: #3498db;
            margin: 0 0 1.5mm;
            line-height: 1.1;
        }

        .folio-date,
        .folio-meta {
            font-size: 8pt;
            color: #1e293b;
            margin: 0.5mm 0 0;
        }

        .header-rule {
            width: 100%;
            margin: 4mm 0 5mm;
            border: 0;
            border-top: 2.5pt solid #3498db;
        }

        .doc-kicker {
            font-size: 8pt;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            color: #3498db;
            margin: 0 0 1mm;
        }

        .doc-title {
            font-size: 13pt;
            font-weight: 700;
            color: #111827;
            margin: 0 0 1.5mm;
            line-height: 1.25;
        }

        .doc-meta {
            font-size: 8.5pt;
            color: #475569;
            margin: 0 0 5mm;
        }

        .partes {
            width: 100%;
            margin: 0 0 5mm;
            page-break-inside: avoid;
        }

        .partes td {
            width: 50%;
            vertical-align: top;
            padding: 0;
        }

        .partes td + td {
            padding-left: 6mm;
        }

        .card-title,
        .dato-label {
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: #3498db;
            margin: 0 0 1mm;
        }

        .party-name,
        .dato-value {
            font-size: 9.5pt;
            font-weight: 700;
            color: #111827;
            margin: 0 0 0.8mm;
        }

        .party-line,
        .desc p,
        .dato-text {
            font-size: 8.5pt;
            color: #334155;
            margin: 0 0 0.6mm;
        }

        .datos {
            width: 100%;
            margin: 0 0 4mm;
        }

        .datos td {
            width: 50%;
            vertical-align: top;
            padding: 0 4mm 3mm 0;
        }

        .datos td.full {
            width: 100%;
            padding-right: 0;
        }

        .desc {
            margin: 0 0 4mm;
        }

        .desc p {
            color: #111827;
        }

        .sello {
            margin: 0 0 5mm;
            padding: 3mm 4mm;
            border-left: 3px solid #3498db;
            background: #f8fbff;
            page-break-inside: avoid;
        }

        .sello strong {
            display: block;
            color: #1e3a8a;
            font-size: 9.5pt;
            margin-bottom: 1mm;
        }

        .sello span {
            display: block;
            color: #334155;
            font-size: 8.5pt;
            margin-top: 0.5mm;
        }

        .section-title {
            font-size: 11pt;
            font-weight: 700;
            color: #2c3e50;
            margin: 5mm 0 2.5mm;
        }

        table.conceptos {
            width: 100%;
            margin: 0 0 3mm;
        }

        table.conceptos thead {
            display: table-header-group;
        }

        table.conceptos th {
            background: #3498db;
            color: #ffffff;
            font-size: 7.5pt;
            font-weight: 700;
            text-transform: uppercase;
            text-align: left;
            padding: 2mm 1.6mm;
            vertical-align: middle;
        }

        table.conceptos td {
            border: 0.4pt solid #d7e3f2;
            padding: 2mm 1.6mm;
            font-size: 8.5pt;
            vertical-align: top;
            color: #1e293b;
            word-wrap: break-word;
        }

        table.conceptos tr.par td {
            background: #f4f9ff;
        }

        .col-num { width: 8mm; text-align: center; }
        .col-clave { width: 28mm; }
        .col-cant { width: 24mm; }
        .col-tipo { width: 18mm; }
        .col-auth { width: 26mm; }

        th.col-num,
        td.col-num,
        th.col-cant,
        td.col-cant,
        th.col-tipo,
        td.col-tipo,
        th.col-auth,
        td.col-auth {
            text-align: center;
        }

        .concepto-nombre {
            font-weight: 700;
            font-size: 8.5pt;
            color: #111827;
        }

        .nota {
            display: block;
            margin-top: 0.8mm;
            color: #475569;
            font-size: 7.5pt;
        }

        .rechazo { color: #b42318; }

        .bloque {
            margin: 0 0 3mm;
            page-break-inside: avoid;
        }

        .terms {
            margin: 4mm 0 0;
        }

        .terms h3 {
            font-size: 11pt;
            font-weight: 700;
            color: #2c3e50;
            margin: 0 0 2mm;
        }

        .terms ol {
            margin: 0;
            padding: 0 0 0 5mm;
        }

        .terms li {
            font-size: 8.5pt;
            color: #111827;
            margin: 0 0 1.2mm;
            text-align: justify;
        }

        .firmas {
            width: 100%;
            margin-top: 12mm;
            page-break-inside: avoid;
        }

        .firmas td {
            width: 50%;
            vertical-align: top;
            padding: 0 8mm 0 0;
        }

        .firmas td + td {
            padding: 0 0 0 8mm;
        }

        .firma-rol {
            font-size: 8pt;
            font-weight: 700;
            color: #3498db;
            text-transform: uppercase;
            margin: 0 0 12mm;
        }

        .firma-linea {
            border-top: 0.7pt solid #64748b;
            padding-top: 1.5mm;
        }

        .firma-nombre {
            font-size: 9pt;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }

        .firma-cargo {
            font-size: 8pt;
            color: #475569;
            margin: 0.4mm 0 0;
        }

        .footer {
            position: fixed;
            left: 25mm;
            right: 25mm;
            bottom: 10mm;
            height: 8mm;
            border-top: 0.5pt solid #dbe3ee;
            padding-top: 1.5mm;
        }

        .footer-table {
            width: 100%;
        }

        .footer-table td {
            font-size: 7.5pt;
            color: #64748b;
            vertical-align: middle;
        }

        .footer-center {
            text-align: center;
            color: #3498db;
        }

        .footer-right {
            text-align: right;
        }
    </style>
</head>
<body>
    @php
        $fabricante = $doc['fabricante'];
        $cliente = $doc['cliente'];
        $partesDatos = is_array($doc['datos_partes'] ?? null) ? $doc['datos_partes'] : [];
    @endphp

    <div class="footer">
        <table class="footer-table">
            <tr>
                <td>{{ $doc['folio'] }}{{ !empty($doc['version']) ? ' · v'.$doc['version'] : '' }}</td>
                <td class="footer-center">Contrato de fabricación de piezas</td>
                <td class="footer-right">&nbsp;</td>
            </tr>
        </table>
    </div>

    <table class="marco">
        <thead>
            <tr><td><div class="marco-espacio">&nbsp;</div></td></tr>
        </thead>
        <tfoot>
            <tr><td><div class="marco-espacio">&nbsp;</div></td></tr>
        </tfoot>
        <tbody>
            <tr>
                <td class="marco-cuerpo">

    <table class="header">
        <tr>
            <td class="logo-cell">
                <div class="logo-box">
                    @if ($fabricante['logo'] !== '')
                        <img src="{{ $fabricante['logo'] }}" alt="">
                    @else
                        <div class="logo-fallback">{{ $fabricante['inicial'] }}</div>
                    @endif
                </div>
            </td>
            <td class="emisor-cell">
                <p class="emisor-name">{{ $fabricante['nombre'] }}</p>
                @foreach ($fabricante['lineas'] as $linea)
                    <p class="emisor-line">{{ $linea }}</p>
                @endforeach
            </td>
            <td class="folio-cell">
                <p class="folio-label">Contrato</p>
                <p class="folio-number">{{ $doc['folio'] }}</p>
                <p class="folio-date">{{ $doc['fecha_documento'] }}</p>
                @if (!empty($doc['version']))
                    <p class="folio-meta">Versión {{ $doc['version'] }}</p>
                @endif
                <p class="folio-meta">{{ $doc['estado_etiqueta'] }}</p>
            </td>
        </tr>
    </table>
    <div class="header-rule"></div>

    <p class="doc-kicker">Contrato de fabricación de piezas</p>
    <h1 class="doc-title">{{ $doc['nombre'] !== '' ? $doc['nombre'] : 'Contrato '.$doc['folio'] }}</h1>
    <p class="doc-meta">
        {{ $doc['proyecto'] !== '' ? $doc['proyecto'] : 'Sin proyecto' }}
        · {{ $doc['estado_etiqueta'] }}
    </p>

    @if (!empty($doc['sello']))
        <div class="sello">
            <strong>Sello de acuerdo · versión {{ $doc['sello']['version'] }}</strong>
            <span>{{ $doc['sello']['empresa'] ?: 'Empresa cliente' }} · {{ $doc['sello']['usuario'] ?: 'Usuario' }} · {{ $doc['sello']['fecha'] }}</span>
            <span>La empresa cliente aceptó este contrato. Esta versión queda como punto de acuerdo.</span>
        </div>
    @endif

    <table class="partes">
        <tr>
            <td>
                <p class="card-title">Fabricante</p>
                <p class="party-name">{{ $fabricante['nombre'] }}</p>
                @foreach ($fabricante['lineas'] as $linea)
                    <p class="party-line">{{ $linea }}</p>
                @endforeach
                @if ($fabricante['contacto_nombre'] !== '')
                    <p class="party-line">{{ $fabricante['contacto_nombre'] }}{{ $fabricante['contacto_cargo'] !== '' ? ' · '.$fabricante['contacto_cargo'] : '' }}</p>
                @endif
            </td>
            <td>
                <p class="card-title">Cliente</p>
                <p class="party-name">{{ $cliente['nombre'] }}</p>
                @foreach ($cliente['lineas'] as $linea)
                    <p class="party-line">{{ $linea }}</p>
                @endforeach
                @if ($cliente['contacto_nombre'] !== '')
                    <p class="party-line">{{ $cliente['contacto_nombre'] }}{{ $cliente['contacto_cargo'] !== '' ? ' · '.$cliente['contacto_cargo'] : '' }}</p>
                @endif
            </td>
        </tr>
    </table>

    <table class="datos">
        <tr>
            <td>
                <p class="dato-label">Proyecto</p>
                <p class="dato-value">{{ $doc['proyecto'] !== '' ? $doc['proyecto'] : '—' }}</p>
            </td>
            <td>
                <p class="dato-label">Plazo de entrega</p>
                <p class="dato-value">{{ $doc['plazo'] !== '' ? $doc['plazo'] : 'Sin plazo de entrega' }}</p>
            </td>
        </tr>
        <tr>
            <td>
                <p class="dato-label">Inicio del proyecto</p>
                <p class="dato-value">{{ $doc['fecha_inicio'] !== '' ? $doc['fecha_inicio'] : 'Sin fecha de inicio' }}</p>
            </td>
            <td>
                <p class="dato-label">Cantidad contratada</p>
                <p class="dato-value">{{ (int) ($doc['cantidad'] ?? 0) }}</p>
            </td>
        </tr>
        <tr>
            <td class="full" colspan="2">
                <p class="dato-label">Ubicación</p>
                <p class="dato-value">{{ $doc['direccion'] ?: 'Sin ubicación' }}</p>
            </td>
        </tr>
    </table>

    @if (!empty($doc['descripcion']))
        <div class="desc">
            <p class="card-title">Descripción</p>
            <p>{{ $doc['descripcion'] }}</p>
        </div>
    @endif

    <div class="section-title">Conceptos</div>
    <table class="conceptos">
        <thead>
            <tr>
                <th class="col-num">#</th>
                <th>Concepto</th>
                <th class="col-clave">Clave</th>
                <th class="col-cant">Cantidad</th>
                <th class="col-auth">Autorización</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($doc['tipos'] as $index => $tipo)
                <tr class="{{ $index % 2 === 1 ? 'par' : '' }}">
                    <td class="col-num">{{ $index + 1 }}</td>
                    <td>
                        <span class="concepto-nombre">{{ $tipo['nombre'] ?? 'Concepto' }}</span>
                        @if (!empty($tipo['material']))
                            <span class="nota">Material: {{ $tipo['material'] }}</span>
                        @endif
                        @if (!empty($tipo['especificaciones_fabricacion']))
                            <span class="nota">Especificaciones: {{ $tipo['especificaciones_fabricacion'] }}</span>
                        @endif
                        @if (!empty($tipo['acabado']))
                            <span class="nota">Acabado: {{ $tipo['acabado'] }}</span>
                        @endif
                        @foreach (($tipo['caracteristicas_adicionales'] ?? []) as $caracteristica)
                            @if (!empty($caracteristica['nombre']) && !empty($caracteristica['valor']))
                                <span class="nota">{{ $caracteristica['nombre'] }}: {{ $caracteristica['valor'] }}</span>
                            @endif
                        @endforeach
                        @if (!empty($tipo['especificaciones_control_calidad']))
                            <span class="nota">Control: {{ $tipo['especificaciones_control_calidad'] }}</span>
                        @endif
                        @foreach (($tipo['planos'] ?? []) as $plano)
                            <span class="nota">Plano: {{ $plano['titulo'] ?: ($plano['nombre'] ?? 'Plano') }}</span>
                        @endforeach
                        @foreach (($tipo['anexos'] ?? []) as $anexo)
                            <span class="nota">Anexo: {{ $anexo['titulo'] ?: ($anexo['nombre'] ?? 'Anexo') }}</span>
                        @endforeach
                    </td>
                    <td class="col-clave">{{ $tipo['clave_base'] ?? '—' }}</td>
                    <td class="col-cant">{{ $tipo['cantidad'] ?? '' }} {{ $tipo['unidad_medida'] ?? '' }}</td>
                    <td class="col-auth">
                        {{ match ($tipo['estado_autorizacion'] ?? 'pendiente') {
                            'autorizado' => 'Autorizado',
                            'rechazado' => 'Rechazado',
                            default => 'Pendiente',
                        } }}
                        @if (!empty($tipo['autorizado_por']))
                            <span class="nota">{{ $tipo['autorizado_por'] }}</span>
                        @endif
                        @if (!empty($tipo['motivo_rechazo']))
                            <span class="nota rechazo">{{ $tipo['motivo_rechazo'] }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="5">Sin conceptos.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @if (!empty($doc['archivos']))
        <div class="section-title">Anexos</div>
        <table class="conceptos">
            <thead>
                <tr>
                    <th class="col-num">#</th>
                    <th>Anexo</th>
                    <th class="col-tipo">Tipo</th>
                    <th class="col-auth">Autorización</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($doc['archivos'] as $index => $archivo)
                    <tr class="{{ $index % 2 === 1 ? 'par' : '' }}">
                        <td class="col-num">{{ $index + 1 }}</td>
                        <td>
                            <span class="concepto-nombre">{{ $archivo['titulo'] ?: ($archivo['nombre'] ?? 'Anexo') }}</span>
                            @if (!empty($archivo['nombre']) && ($archivo['titulo'] ?? '') !== '' && $archivo['titulo'] !== $archivo['nombre'])
                                <span class="nota">{{ $archivo['nombre'] }}</span>
                            @endif
                            @if (!empty($archivo['descripcion']))
                                <span class="nota">{{ $archivo['descripcion'] }}</span>
                            @endif
                        </td>
                        <td class="col-tipo">{{ ($archivo['alcance'] ?? '') === 'foto' ? 'Foto' : 'Plano' }}</td>
                        <td class="col-auth">
                            @if (($archivo['alcance'] ?? '') === 'foto')
                                —
                            @else
                                {{ match ($archivo['estado_autorizacion'] ?? 'pendiente') {
                                    'autorizado' => 'Autorizado',
                                    'rechazado' => 'Rechazado',
                                    default => 'Pendiente',
                                } }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (!empty($partesDatos['genera']['usar_constancia']) || !empty($partesDatos['cliente']['usar_constancia']) || !empty($partesDatos['genera']['usar_cuentas']) || !empty($partesDatos['cliente']['usar_cuentas']) || !empty($partesDatos['genera']['usar_encargado']) || !empty($partesDatos['cliente']['usar_encargado']))
        <div class="section-title">Datos de las empresas</div>
        @foreach (['genera' => 'Fabricante', 'cliente' => 'Cliente'] as $clave => $rol)
            @php $parte = $partesDatos[$clave] ?? null; @endphp
            @if (is_array($parte) && (!empty($parte['usar_constancia']) || !empty($parte['usar_cuentas']) || !empty($parte['usar_encargado'])))
                <div class="bloque">
                    <p class="card-title">{{ $rol }}</p>
                    @if (!empty($parte['usar_encargado']) && !empty($parte['representante']['nombre']))
                        <p class="dato-text">Encargado: {{ $parte['representante']['nombre'] }}{{ !empty($parte['representante']['cargo']) ? ' · '.$parte['representante']['cargo'] : '' }}</p>
                    @endif
                    @if (!empty($parte['usar_constancia']))
                        <p class="dato-text">RFC: {{ $parte['fiscal']['rfc'] ?? '—' }}</p>
                        <p class="dato-text">Razón social: {{ $parte['fiscal']['razon_social'] ?? '—' }}</p>
                        @if (!empty($parte['fiscal']['regimen']))
                            <p class="dato-text">Régimen: {{ $parte['fiscal']['regimen'] }}</p>
                        @endif
                        @if (!empty($parte['fiscal']['direccion']))
                            <p class="dato-text">Domicilio fiscal: {{ $parte['fiscal']['direccion'] }}</p>
                        @endif
                    @endif
                    @if (!empty($parte['usar_cuentas']))
                        @foreach (($parte['cuentas'] ?? []) as $cuenta)
                            <p class="dato-text">Cuenta: {{ $cuenta['banco'] ?? 'Banco' }}{{ !empty($cuenta['titular']) ? ' · '.$cuenta['titular'] : '' }} · CLABE {{ $cuenta['clabe'] ?? '—' }}</p>
                        @endforeach
                    @endif
                </div>
            @endif
        @endforeach
    @endif

    @if (!empty($doc['terminos']))
        <div class="terms">
            <h3>Términos y condiciones</h3>
            <ol>
                @foreach ($doc['terminos'] as $linea)
                    <li>{{ $linea }}</li>
                @endforeach
            </ol>
        </div>
    @endif

    <table class="firmas">
        <tr>
            <td>
                <p class="firma-rol">Fabricante</p>
                <div class="firma-linea">
                    <p class="firma-nombre">{{ $fabricante['contacto_nombre'] !== '' ? $fabricante['contacto_nombre'] : $fabricante['nombre'] }}</p>
                    <p class="firma-cargo">{{ $fabricante['contacto_cargo'] !== '' ? $fabricante['contacto_cargo'] : $fabricante['nombre'] }}</p>
                </div>
            </td>
            <td>
                <p class="firma-rol">Cliente</p>
                <div class="firma-linea">
                    <p class="firma-nombre">{{ $cliente['contacto_nombre'] !== '' ? $cliente['contacto_nombre'] : $cliente['nombre'] }}</p>
                    <p class="firma-cargo">{{ $cliente['contacto_cargo'] !== '' ? $cliente['contacto_cargo'] : $cliente['nombre'] }}</p>
                </div>
            </td>
        </tr>
    </table>

                </td>
            </tr>
        </tbody>
    </table>

    <script type="text/php">
        if (isset($pdf)) {
            $pdf->page_script(function ($pageNumber, $pageCount, $canvas, $fontMetrics) {
                $font = $fontMetrics->getFont('DejaVu Sans');
                $text = 'Página '.$pageNumber.' de '.$pageCount;
                $size = 7.5;
                $width = $fontMetrics->getTextWidth($text, $font, $size);
                $margen = 25 * 72 / 25.4;
                $x = $canvas->get_width() - $margen - $width;
                $y = $canvas->get_height() - (16 * 72 / 25.4);
                $canvas->text($x, $y, $text, $font, $size, [0.39, 0.45, 0.55]);
            });
        }
    </script>
</body>
</html>
