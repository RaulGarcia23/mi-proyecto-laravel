<?php

namespace App\Services;

use App\Models\Hermano;
use App\Models\ReciboCuota;
use App\Models\Remesa;
use App\Support\Iban;
use App\Support\Sepa;
use DOMDocument;
use DOMElement;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class GeneradorSepaService
{
    public const ESQUEMA = 'urn:iso:std:iso:20022:tech:xsd:pain.008.001.02';

    public function __construct(private readonly AjusteService $ajustes) {}

    public static function referenciaMandato(Hermano $hermano): string
    {
        return 'RESU'.str_pad((string) $hermano->numero, 6, '0', STR_PAD_LEFT);
    }

    /** @param Collection<int, ReciboCuota> $recibos */
    public function generar(Remesa $remesa, Collection $recibos, ?Carbon $creacion = null): string
    {
        $idAcreedor = (string) $this->ajustes->idAcreedorSepa();
        $nombreAcreedor = $this->ajustes->nombreAcreedorSepa();
        $total = number_format((float) $recibos->sum(fn (ReciboCuota $r) => (float) $r->importe), 2, '.', '');
        $creacion ??= now();

        $doc = new DOMDocument('1.0', 'UTF-8');
        $doc->formatOutput = true;
        $raiz = $doc->createElementNS(self::ESQUEMA, 'Document');
        $doc->appendChild($raiz);
        $inicio = $this->hijo($doc, $raiz, 'CstmrDrctDbtInitn');

        $cabecera = $this->hijo($doc, $inicio, 'GrpHdr');
        $this->hijo($doc, $cabecera, 'MsgId', Sepa::texto($remesa->referencia.'-'.$creacion->format('YmdHis'), 35));
        $this->hijo($doc, $cabecera, 'CreDtTm', $creacion->format('Y-m-d\TH:i:s'));
        $this->hijo($doc, $cabecera, 'NbOfTxs', (string) $recibos->count());
        $this->hijo($doc, $cabecera, 'CtrlSum', $total);
        $iniciador = $this->hijo($doc, $cabecera, 'InitgPty');
        $this->hijo($doc, $iniciador, 'Nm', $nombreAcreedor);
        $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $iniciador, 'Id'), 'OrgId'), 'Othr'), 'Id', $idAcreedor);

        $pago = $this->hijo($doc, $inicio, 'PmtInf');
        $this->hijo($doc, $pago, 'PmtInfId', Sepa::texto($remesa->referencia, 35));
        $this->hijo($doc, $pago, 'PmtMtd', 'DD');
        $this->hijo($doc, $pago, 'BtchBookg', 'true');
        $this->hijo($doc, $pago, 'NbOfTxs', (string) $recibos->count());
        $this->hijo($doc, $pago, 'CtrlSum', $total);
        $tipo = $this->hijo($doc, $pago, 'PmtTpInf');
        $this->hijo($doc, $this->hijo($doc, $tipo, 'SvcLvl'), 'Cd', 'SEPA');
        $this->hijo($doc, $this->hijo($doc, $tipo, 'LclInstrm'), 'Cd', 'CORE');
        $this->hijo($doc, $tipo, 'SeqTp', 'RCUR');
        $this->hijo($doc, $pago, 'ReqdColltnDt', $remesa->fecha_cobro->format('Y-m-d'));
        $this->hijo($doc, $this->hijo($doc, $pago, 'Cdtr'), 'Nm', $nombreAcreedor);
        $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $pago, 'CdtrAcct'), 'Id'), 'IBAN', (string) Iban::normalizar($remesa->cuenta->iban));
        $this->entidad($doc, $this->hijo($doc, $pago, 'CdtrAgt'), null);
        $this->hijo($doc, $pago, 'ChrgBr', 'SLEV');
        $esquema = $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $pago, 'CdtrSchmeId'), 'Id'), 'PrvtId'), 'Othr');
        $this->hijo($doc, $esquema, 'Id', $idAcreedor);
        $this->hijo($doc, $this->hijo($doc, $esquema, 'SchmeNm'), 'Prtry', 'SEPA');

        foreach ($recibos as $recibo) {
            $hermano = $recibo->hermano;
            $operacion = $this->hijo($doc, $pago, 'DrctDbtTxInf');
            $this->hijo($doc, $this->hijo($doc, $operacion, 'PmtId'), 'EndToEndId', Sepa::texto($recibo->numero, 35));
            $importe = $this->hijo($doc, $operacion, 'InstdAmt', number_format((float) $recibo->importe, 2, '.', ''));
            $importe->setAttribute('Ccy', 'EUR');
            $mandato = $this->hijo($doc, $this->hijo($doc, $operacion, 'DrctDbtTx'), 'MndtRltdInf');
            $this->hijo($doc, $mandato, 'MndtId', self::referenciaMandato($hermano));
            $this->hijo($doc, $mandato, 'DtOfSgntr', ($hermano->fecha_mandato ?? $hermano->fecha_alta ?? $recibo->anioCofrade->fechaInicio())->format('Y-m-d'));
            $this->entidad($doc, $this->hijo($doc, $operacion, 'DbtrAgt'), $hermano->bic);
            $this->hijo($doc, $this->hijo($doc, $operacion, 'Dbtr'), 'Nm', Sepa::texto($hermano->titular_nombre ?: $hermano->nombre_completo, 70));
            $this->hijo($doc, $this->hijo($doc, $this->hijo($doc, $operacion, 'DbtrAcct'), 'Id'), 'IBAN', (string) Iban::normalizar($hermano->iban));
            $this->hijo($doc, $this->hijo($doc, $operacion, 'RmtInf'), 'Ustrd', Sepa::texto($remesa->concepto.' - Hermano '.$hermano->numero, 140));
        }

        return (string) $doc->saveXML();
    }

    private function entidad(DOMDocument $doc, DOMElement $padre, ?string $bic): void
    {
        $institucion = $this->hijo($doc, $padre, 'FinInstnId');
        $bic = $bic === null ? '' : strtoupper(trim($bic));

        if (preg_match('/^[A-Z]{6}[A-Z0-9]{2}([A-Z0-9]{3})?$/', $bic) === 1) {
            $this->hijo($doc, $institucion, 'BIC', $bic);
        } else {
            $this->hijo($doc, $this->hijo($doc, $institucion, 'Othr'), 'Id', 'NOTPROVIDED');
        }
    }

    private function hijo(DOMDocument $doc, DOMElement $padre, string $nombre, ?string $texto = null): DOMElement
    {
        $elemento = $doc->createElementNS(self::ESQUEMA, $nombre);
        if ($texto !== null) {
            $elemento->appendChild($doc->createTextNode($texto));
        }
        $padre->appendChild($elemento);

        return $elemento;
    }
}
