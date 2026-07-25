<!DOCTYPE html>
<html lang="fr">
    <head>
        <meta charset="utf-8">
        <title>{{ __('Statistiques') }}</title>
        <style>
            body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; color: #1a1a19; }
            h1 { font-size: 18px; margin-bottom: 2px; }
            p.subtitle { color: #52514e; margin-top: 0; margin-bottom: 20px; }
            h2 { font-size: 13px; margin-top: 24px; margin-bottom: 8px; border-bottom: 1px solid #e1e0d9; padding-bottom: 4px; }
            table { width: 100%; border-collapse: collapse; margin-bottom: 4px; }
            th, td { text-align: left; padding: 5px 8px; border-bottom: 1px solid #e1e0d9; }
            th { color: #52514e; font-weight: normal; text-transform: uppercase; font-size: 9px; }
            td.value { text-align: right; }
            .stats-row td { width: 33%; border: 1px solid #e1e0d9; padding: 10px; }
            .stats-row .label { color: #52514e; font-size: 9px; text-transform: uppercase; }
            .stats-row .value { font-size: 20px; font-weight: bold; text-align: left; }
            .empty { color: #898781; font-style: italic; }
        </style>
    </head>
    <body>
        <h1>{{ config('app.name') }} — {{ __('Statistiques') }}</h1>
        <p class="subtitle">{{ __('Généré le :date', ['date' => now()->format('d/m/Y à H:i')]) }}</p>

        <table class="stats-row">
            <tr>
                <td>
                    <div class="label">{{ __('Emprunts (total)') }}</div>
                    <div class="value">{{ $overview['total_borrowings'] }}</div>
                </td>
                <td>
                    <div class="label">{{ __('Emprunts en cours') }}</div>
                    <div class="value">{{ $overview['active_borrowings'] }}</div>
                </td>
                <td>
                    <div class="label">{{ __('Taux de retard') }}</div>
                    <div class="value">{{ $overview['overdue_rate'] }}%</div>
                </td>
            </tr>
        </table>

        <h2>{{ __('Tendance des emprunts (6 derniers mois)') }}</h2>
        @if ($overview['monthly_trend']->sum('total') > 0)
            <table>
                <tr>
                    @foreach ($overview['monthly_trend'] as $row)
                        <th>{{ $row['label'] }}</th>
                    @endforeach
                </tr>
                <tr>
                    @foreach ($overview['monthly_trend'] as $row)
                        <td class="value">{{ $row['total'] }}</td>
                    @endforeach
                </tr>
            </table>
        @else
            <p class="empty">{{ __('Aucune donnée.') }}</p>
        @endif

        <h2>{{ __('Ouvrages les plus empruntés') }}</h2>
        @if ($overview['top_books']->isEmpty())
            <p class="empty">{{ __('Aucune donnée.') }}</p>
        @else
            <table>
                @foreach ($overview['top_books'] as $row)
                    <tr>
                        <td>{{ $row['title'] }}</td>
                        <td class="value">{{ $row['total'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <h2>{{ __('Catégories les plus empruntées') }}</h2>
        @if ($overview['top_categories']->isEmpty())
            <p class="empty">{{ __('Aucune donnée.') }}</p>
        @else
            <table>
                @foreach ($overview['top_categories'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="value">{{ $row['total'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <h2>{{ __('Membres les plus actifs') }}</h2>
        @if ($overview['top_borrowers']->isEmpty())
            <p class="empty">{{ __('Aucune donnée.') }}</p>
        @else
            <table>
                @foreach ($overview['top_borrowers'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="value">{{ $row['total'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif

        <h2>{{ __('Occupation par succursale') }}</h2>
        @if ($overview['branch_occupancy']->isEmpty())
            <p class="empty">{{ __('Aucune donnée.') }}</p>
        @else
            <table>
                <tr>
                    <th>{{ __('Succursale') }}</th>
                    <th class="value">{{ __('Empruntés') }}</th>
                    <th class="value">{{ __('Total') }}</th>
                </tr>
                @foreach ($overview['branch_occupancy'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}</td>
                        <td class="value">{{ $row['borrowed_copies'] }}</td>
                        <td class="value">{{ $row['total_copies'] }}</td>
                    </tr>
                @endforeach
            </table>
        @endif
    </body>
</html>
