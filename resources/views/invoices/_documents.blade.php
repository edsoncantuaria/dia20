@php
    use App\Domain\Obligations\MeiReference;
@endphp

<form class="card upload-nota animar d1" method="POST" enctype="multipart/form-data"
      action="{{ route('invoices.documents.store', $business) }}">
    @csrf
    <div class="campo">
        <label for="nfse-xml">XML da NFS-e emitida
            <x-info-popover label="Layouts de XML aceitos">
                Layouts lidos: NFS-e Nacional (Emissor Nacional) e ABRASF municipal. XML fora desses layouts fica em “revisar” para completar manualmente. O arquivo fica guardado só nesta conta.
            </x-info-popover>
        </label>
        <input type="file" id="nfse-xml" name="xml" accept=".xml,application/xml,text/xml" required>
    </div>
    <button class="btn" type="submit">Organizar XML</button>
</form>

<div class="card animar d2" style="padding: 8px 28px 22px; margin-bottom: 20px;">
    <div class="linha" style="border-top:none;">
        <h2 style="font-size:16px;">XMLs organizados
            @if ($reviewCount > 0)
                <span class="selo st-vencendo"><span class="ponto"></span>{{ $reviewCount }} em revisar</span>
            @endif
        </h2>
        <div class="lado">
            <div class="data">{{ MeiReference::formatBrl($documentsTotal) }}</div>
            <div class="muted" style="font-size:13px;">ISS somado: {{ MeiReference::formatBrl($documentsIssTotal) }}</div>
        </div>
    </div>

    <form class="busca-notas" method="GET" action="{{ route('invoices.index', $business) }}" role="search">
        <input type="hidden" name="ano" value="{{ $year }}">
        <input type="hidden" name="mes" value="{{ $month }}">
        <div class="campo campo-busca">
            <label for="busca-notas">Buscar nota</label>
            <input type="search" id="busca-notas" name="q" value="{{ $search }}"
                   placeholder="Número, tomador, CNPJ/CPF ou serviço" autocomplete="off">
        </div>
        <div class="campo">
            <label id="situacao-label">Situação</label>
            <x-combobox name="situacao" label="Situação" :value="$status" :options="[
                'todas' => 'Todas',
                'organizada' => 'Organizadas',
                'revisar' => 'Revisar',
            ]" />
        </div>
        <button class="btn btn-sec" type="submit">Filtrar</button>
    </form>

    <div class="tabela" style="border:none; border-radius:0;">
        <table>
            <thead>
                <tr>
                    <th>Nota</th>
                    <th>Tomador</th>
                    <th>Situação</th>
                    <th class="num">Valor</th>
                    <th class="num">ISS</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($documents as $doc)
                    <tr>
                        <td class="mono">
                            <a href="{{ route('invoices.documents.show', ['business' => $business, 'document' => $doc]) }}">
                                NFS-e {{ $doc->number ?: 'sem número' }}
                            </a>
                            <small style="display:block;" class="muted">
                                {{ $doc->competence_on?->format('m/Y') ?? $doc->original_filename }}
                            </small>
                        </td>
                        <td>
                            <div class="mes">
                                {{ $doc->taker_name ?: 'Tomador não informado' }}
                                <small>{{ $doc->takerDocumentFormatted() ?? $doc->service_description ?? '' }}</small>
                            </div>
                        </td>
                        <td>
                            @if ($doc->isOrganizada())
                                <span class="selo st-pago"><span class="ponto"></span>Organizada</span>
                            @else
                                <span class="selo st-vencendo"><span class="ponto"></span>Revisar</span>
                            @endif
                        </td>
                        <td class="num"><span class="mov entrou">{{ $doc->amount_cents !== null ? MeiReference::formatBrl($doc->amount_cents) : '—' }}</span></td>
                        <td class="num">{{ $doc->iss_cents !== null ? MeiReference::formatBrl($doc->iss_cents) : '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5">
                            <div class="vazio">
                                @if ($search !== '' || $status !== 'todas')
                                    Nenhum XML encontrado para este filtro.
                                @else
                                    Nenhum XML organizado em {{ strtolower($monthName) }} de {{ $year }}. Envie o XML da NFS-e emitida no campo acima.
                                @endif
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
