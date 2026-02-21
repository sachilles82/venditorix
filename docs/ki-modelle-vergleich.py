import openpyxl
from openpyxl import Workbook
from openpyxl.styles import Font, PatternFill, Alignment, Border, Side
from openpyxl.utils import get_column_letter

wb = Workbook()

HEADER_FILL = PatternFill('solid', fgColor='1F4E79')
HEADER_FONT = Font(name='Arial', bold=True, color='FFFFFF', size=10)
CATEGORY_FILL = PatternFill('solid', fgColor='D6E4F0')
CATEGORY_FONT = Font(name='Arial', bold=True, size=10)
DATA_FONT = Font(name='Arial', size=9)
TITLE_FONT = Font(name='Arial', bold=True, size=14, color='1F4E79')
SUBTITLE_FONT = Font(name='Arial', bold=True, size=11, color='2E75B6')
PRICE_FONT = Font(name='Arial', size=9, color='006100')
EXPENSIVE_FONT = Font(name='Arial', size=9, color='9C0006')
TOP_PICK_FILL = PatternFill('solid', fgColor='C6EFCE')
GOOD_FILL = PatternFill('solid', fgColor='E2EFDA')
WARN_FILL = PatternFill('solid', fgColor='FCE4D6')
BAD_FILL = PatternFill('solid', fgColor='FFC7CE')
DEPRECATED_FILL = PatternFill('solid', fgColor='F2F2F2')
DEPRECATED_FONT = Font(name='Arial', size=9, color='999999')
thin_border = Border(
    left=Side(style='thin', color='B4C6E7'),
    right=Side(style='thin', color='B4C6E7'),
    top=Side(style='thin', color='B4C6E7'),
    bottom=Side(style='thin', color='B4C6E7')
)

def style_header(ws, row, cols):
    for c in range(1, cols + 1):
        cell = ws.cell(row=row, column=c)
        cell.font = HEADER_FONT
        cell.fill = HEADER_FILL
        cell.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
        cell.border = thin_border

# ===== SHEET 1: Alle Modelle =====
ws = wb.active
ws.title = "Alle Modelle"
ws.sheet_properties.tabColor = "1F4E79"

headers = [
    'Anbieter', 'Modell', 'API Model-ID', 'Typ',
    'Input\n$/1M', 'Output\n$/1M', 'Blended\n$/1M (3:1)',
    'Kontext', 'Max\nOutput', 'JSON\nSupport',
    'Batch\nDiscount', 'Cache\nDiscount', 'Status',
    'Venditorix\nEignung', 'Quelle'
]

ws.merge_cells(f'A1:{get_column_letter(len(headers))}1')
ws.cell(row=1, column=1, value='Vollstaendiger Modellvergleich: OpenAI | Anthropic | DeepSeek | Mistral (Feb 2026)').font = TITLE_FONT
ws.cell(row=1, column=1).alignment = Alignment(horizontal='center')
ws.row_dimensions[1].height = 30

for c, h in enumerate(headers, 1):
    ws.cell(row=2, column=c, value=h)
style_header(ws, 2, len(headers))
ws.row_dimensions[2].height = 40

# [Anbieter, Modell, API-ID, Typ, Input, Output, Blended(calc), Kontext, MaxOut, JSON, Batch, Cache, Status, Eignung, Quelle]
models = [
    # === OPENAI ===
    ['OpenAI', 'GPT-5 Pro', 'gpt-5-pro', 'Chat', 12.00, 120.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5.2 Pro', 'gpt-5.2-pro', 'Chat', 21.00, 168.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5.2', 'gpt-5.2', 'Chat', 1.75, 14.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Hoch', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5.1', 'gpt-5.1', 'Chat', 1.25, 10.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Hoch', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5', 'gpt-5', 'Chat', 1.25, 10.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Sehr hoch', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5 Mini', 'gpt-5-mini', 'Chat', 0.25, 2.00, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Mittel', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-5 Nano', 'gpt-5-nano', 'Chat', 0.05, 0.40, None, '400K', '128K', 'Ja (nativ)', '50%', '90%', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-4.1', 'gpt-4.1', 'Chat', 2.00, 8.00, None, '1M', '128K', 'Ja (nativ)', '50%', '75%', 'Aktuell', 'Hoch', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-4.1 Mini', 'gpt-4.1-mini', 'Chat', 0.40, 1.60, None, '1M', '128K', 'Ja (nativ)', '50%', '75%', 'Aktuell', 'Mittel', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-4.1 Nano', 'gpt-4.1-nano', 'Chat', 0.10, 0.40, None, '1M', '128K', 'Ja (nativ)', '50%', '75%', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-4o', 'gpt-4o', 'Chat', 2.50, 10.00, None, '128K', '128K', 'Ja (nativ)', '50%', '50%', 'Legacy', 'Hoch', 'openai.com/api/pricing'],
    ['OpenAI', 'GPT-4o Mini', 'gpt-4o-mini', 'Chat', 0.15, 0.60, None, '128K', '128K', 'Ja (nativ)', '50%', '50%', 'Legacy', 'Mittel', 'openai.com/api/pricing'],
    ['OpenAI', 'o4-mini', 'o4-mini', 'Reasoning', 1.10, 4.40, None, '200K', '100K', 'Begrenzt', '50%', '50%', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'o3 Pro', 'o3-pro', 'Reasoning', 20.00, 80.00, None, '200K', '100K', 'Begrenzt', '—', '—', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'o3', 'o3', 'Reasoning', None, None, None, '200K', '100K', 'Begrenzt', '—', '—', 'Aktuell', 'Niedrig', 'openai.com/api/pricing'],
    ['OpenAI', 'o3-mini', 'o3-mini', 'Reasoning', None, None, None, '200K', '100K', 'Begrenzt', '—', '—', 'Legacy', 'Niedrig', 'openai.com/api/pricing'],

    # === ANTHROPIC ===
    ['Anthropic', 'Claude Opus 4.6', 'claude-opus-4-6', 'Chat', 5.00, 25.00, None, '200K (1M beta)', '128K', 'Ja (Tool)', '50%', '90%', 'Aktuell', 'Sehr hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude Sonnet 4.6', 'claude-sonnet-4-6', 'Chat', 3.00, 15.00, None, '200K (1M beta)', '64K', 'Ja (Tool)', '50%', '90%', 'Aktuell', 'Sehr hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude Opus 4.5', 'claude-opus-4-5-20251101', 'Chat', 5.00, 25.00, None, '200K', '128K', 'Ja (Tool)', '50%', '90%', 'Aktuell', 'Sehr hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude Sonnet 4.5', 'claude-sonnet-4-5-20250929', 'Chat', 3.00, 15.00, None, '200K (1M beta)', '64K', 'Ja (Tool)', '50%', '90%', 'Aktuell', 'Sehr hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude Haiku 4.5', 'claude-haiku-4-5-20251001', 'Chat', 1.00, 5.00, None, '200K', '64K', 'Ja (Tool)', '50%', '90%', 'Aktuell', 'Mittel', 'platform.claude.com'],
    ['Anthropic', 'Claude Opus 4.1', 'claude-opus-4-1-20250805', 'Chat', 15.00, 75.00, None, '200K', '128K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Mittel', 'platform.claude.com'],
    ['Anthropic', 'Claude Opus 4', 'claude-opus-4-20250428', 'Chat', 15.00, 75.00, None, '200K', '128K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Mittel', 'platform.claude.com'],
    ['Anthropic', 'Claude Sonnet 4', 'claude-sonnet-4-20250514', 'Chat', 3.00, 15.00, None, '200K (1M beta)', '64K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude 3.5 Sonnet', 'claude-3-5-sonnet-20241022', 'Chat', 3.00, 15.00, None, '200K', '64K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Hoch', 'platform.claude.com'],
    ['Anthropic', 'Claude 3.5 Haiku', 'claude-3-5-haiku-20241022', 'Chat', 0.80, 4.00, None, '200K', '64K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Mittel', 'platform.claude.com'],
    ['Anthropic', 'Claude 3 Opus', 'claude-3-opus-20240229', 'Chat', 15.00, 75.00, None, '200K', '128K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Niedrig', 'platform.claude.com'],
    ['Anthropic', 'Claude 3 Haiku', 'claude-3-haiku-20240307', 'Chat', 0.25, 1.25, None, '200K', '64K', 'Ja (Tool)', '50%', '90%', 'Legacy', 'Niedrig', 'platform.claude.com'],

    # === DEEPSEEK ===
    ['DeepSeek', 'DeepSeek Chat (V3.2)', 'deepseek-chat', 'Chat', 0.28, 0.42, None, '128K', '8K', 'Begrenzt', '—', '90%', 'Aktuell', 'Hoch', 'api-docs.deepseek.com'],
    ['DeepSeek', 'DeepSeek Chat (Cache Hit)', 'deepseek-chat', 'Chat', 0.028, 0.42, None, '128K', '8K', 'Begrenzt', '—', '(incl.)', 'Aktuell', 'Hoch', 'api-docs.deepseek.com'],
    ['DeepSeek', 'DeepSeek Reasoner (V3.2)', 'deepseek-reasoner', 'Reasoning', 0.28, 0.42, None, '128K', '64K', 'Begrenzt', '—', '90%', 'Aktuell', 'Niedrig', 'api-docs.deepseek.com'],
    ['DeepSeek', 'DeepSeek Reasoner (Cache Hit)', 'deepseek-reasoner', 'Reasoning', 0.028, 0.42, None, '128K', '64K', 'Begrenzt', '—', '(incl.)', 'Aktuell', 'Niedrig', 'api-docs.deepseek.com'],

    # === MISTRAL ===
    ['Mistral', 'Mistral Large 3', 'mistral-large-latest', 'Chat', 0.50, 1.50, None, '256K', '256K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Sehr hoch', 'mistral.ai/pricing'],
    ['Mistral', 'Mistral Medium 3.1', 'mistral-medium-3-1-25-08', 'Chat', 0.40, 2.00, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Hoch', 'mistral.ai/pricing'],
    ['Mistral', 'Mistral Medium 3', 'mistral-medium-3', 'Chat', 0.40, 2.00, None, '131K', '131K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Hoch', 'mistral.ai/pricing'],
    ['Mistral', 'Mistral Small 3.2', 'mistral-small-3.2-2501', 'Chat', 0.10, 0.30, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Mittel', 'mistral.ai/pricing'],
    ['Mistral', 'Ministral 3 14B', 'ministral-3-14b-25-12', 'Chat', 0.20, 0.20, None, '262K', '262K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Mittel', 'mistral.ai/pricing'],
    ['Mistral', 'Ministral 3 8B', 'ministral-3-8b-25-12', 'Chat', 0.15, 0.15, None, '256K', '256K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Ministral 3 3B', 'ministral-3-3b-25-12', 'Chat', 0.10, 0.10, None, '131K', '131K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Magistral Medium 1.2', 'magistral-medium-1-2-25-09', 'Reasoning', 2.00, 5.00, None, '128K', '—', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Magistral Small 1.2', 'magistral-small-1-2-25-09', 'Reasoning', 0.50, 1.50, None, '128K', '—', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Codestral', 'codestral-2508', 'Code', 0.30, 0.90, None, '256K', '256K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Devstral 2', 'devstral-2-25-12', 'Code', 0.40, 2.00, None, '256K', '256K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Devstral Small 1.1', 'devstral-small-1-1', 'Code', 0.10, 0.30, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Pixtral Large', 'pixtral-large-2411', 'Vision', 2.00, 6.00, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Pixtral 12B', 'pixtral-12b-2409', 'Vision', 0.15, 0.15, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Aktuell', 'Niedrig', 'mistral.ai/pricing'],
    ['Mistral', 'Mistral Large 2 (2411)', 'mistral-large-2411', 'Chat', 2.00, 6.00, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Legacy', 'Mittel', 'mistral.ai/pricing'],
    ['Mistral', 'Mistral Nemo', 'mistral-nemo-2407', 'Chat', 0.15, 0.15, None, '128K', '128K', 'Ja (nativ)', '—', '—', 'Legacy', 'Niedrig', 'mistral.ai/pricing'],
]

# Calculate blended
for m in models:
    if m[4] is not None and m[5] is not None:
        m[6] = round((m[4] * 3 + m[5]) / 4, 4)

row = 3
current_provider = None
for m in models:
    if m[0] != current_provider:
        current_provider = m[0]
        ws.merge_cells(start_row=row, start_column=1, end_row=row, end_column=len(headers))
        label_map = {
            'OpenAI': 'OPENAI (US) — openai.com/api/pricing',
            'Anthropic': 'ANTHROPIC (US) — platform.claude.com/docs/en/about-claude/pricing',
            'DeepSeek': 'DEEPSEEK (CN) — api-docs.deepseek.com/quick_start/pricing',
            'Mistral': 'MISTRAL AI (EU/FR) — mistral.ai/pricing',
        }
        cell = ws.cell(row=row, column=1, value=label_map.get(m[0], m[0]))
        cell.font = CATEGORY_FONT
        cell.fill = CATEGORY_FILL
        cell.alignment = Alignment(horizontal='left', vertical='center')
        for c in range(1, len(headers) + 1):
            ws.cell(row=row, column=c).border = thin_border
            ws.cell(row=row, column=c).fill = CATEGORY_FILL
        ws.row_dimensions[row].height = 25
        row += 1

    is_legacy = m[12] == 'Legacy'
    for c, val in enumerate(m, 1):
        cell = ws.cell(row=row, column=c, value=val if val is not None else '—')
        cell.font = DEPRECATED_FONT if is_legacy else DATA_FONT
        cell.alignment = Alignment(vertical='center', wrap_text=True)
        cell.border = thin_border
        if is_legacy:
            cell.fill = DEPRECATED_FILL

    # Color: Eignung
    eignung = m[13]
    ecell = ws.cell(row=row, column=14)
    if eignung == 'Sehr hoch':
        ecell.fill = TOP_PICK_FILL
        ecell.font = Font(name='Arial', bold=True, size=9, color='006100')
    elif eignung == 'Hoch':
        ecell.fill = GOOD_FILL
        ecell.font = Font(name='Arial', size=9, color='006100')
    elif eignung == 'Mittel':
        ecell.fill = WARN_FILL
    elif eignung == 'Niedrig' and not is_legacy:
        ecell.fill = BAD_FILL

    # Prices
    for pc in [5, 6, 7]:
        pcell = ws.cell(row=row, column=pc)
        if isinstance(pcell.value, (int, float)):
            pcell.number_format = '$#,##0.000'
            if not is_legacy:
                pcell.font = EXPENSIVE_FONT if pcell.value > 10 else PRICE_FONT

    ws.row_dimensions[row].height = 20
    row += 1

col_widths = [12, 24, 32, 10, 10, 10, 12, 14, 10, 12, 10, 10, 10, 12, 28]
for i, w in enumerate(col_widths, 1):
    ws.column_dimensions[get_column_letter(i)].width = w

ws.auto_filter.ref = f"A2:{get_column_letter(len(headers))}{row - 1}"
ws.freeze_panes = 'A3'

# ===== SHEET 2: Preisranking (sortiert) =====
ws2 = wb.create_sheet("Preisranking")
ws2.sheet_properties.tabColor = "006100"

ws2.merge_cells('A1:G1')
ws2.cell(row=1, column=1, value='Preisranking: Alle Text-Modelle sortiert nach Blended-Preis (3:1 Input:Output)').font = TITLE_FONT
ws2.cell(row=1, column=1).alignment = Alignment(horizontal='center')
ws2.row_dimensions[1].height = 30

p_headers = ['#', 'Anbieter', 'Modell', 'Input $/1M', 'Output $/1M', 'Blended $/1M', 'Kosten\n10K Scripts*']
for j, h in enumerate(p_headers):
    cell = ws2.cell(row=3, column=j + 1, value=h)
    cell.font = HEADER_FONT
    cell.fill = HEADER_FILL
    cell.alignment = Alignment(horizontal='center', vertical='center', wrap_text=True)
    cell.border = thin_border

# Filter: nur Chat/Reasoning mit Preis, sortieren
priced = [m for m in models if m[4] is not None and m[3] in ('Chat', 'Reasoning')]
priced.sort(key=lambda x: x[6] if x[6] else 999)

for i, m in enumerate(priced):
    r = 4 + i
    vals = [i + 1, m[0], m[1], m[4], m[5], m[6], round(m[6] * 20, 2) if m[6] else '—']
    for j, v in enumerate(vals):
        cell = ws2.cell(row=r, column=j + 1, value=v)
        cell.font = DATA_FONT
        cell.alignment = Alignment(vertical='center')
        cell.border = thin_border
        if j >= 3 and isinstance(v, (int, float)):
            cell.number_format = '$#,##0.00'
            if v <= 1:
                cell.font = PRICE_FONT
            elif v > 10:
                cell.font = EXPENSIVE_FONT

ws2.column_dimensions['A'].width = 5
ws2.column_dimensions['B'].width = 14
ws2.column_dimensions['C'].width = 28
for c in range(4, 8):
    ws2.column_dimensions[get_column_letter(c)].width = 14

note_r = 4 + len(priced) + 1
ws2.cell(row=note_r, column=1, value='* 10K Scripts a ~2.000 Tokens (Input+Output) = 20M Tokens total').font = Font(name='Arial', italic=True, size=9, color='666666')

# ===== SHEET 3: config/ai.php Update =====
ws3 = wb.create_sheet("config ai.php Update")
ws3.sheet_properties.tabColor = "FFC000"

ws3.merge_cells('A1:D1')
ws3.cell(row=1, column=1, value='Empfohlene Erweiterungen fuer config/ai.php').font = TITLE_FONT
ws3.cell(row=1, column=1).alignment = Alignment(horizontal='center')
ws3.row_dimensions[1].height = 30

ws3.merge_cells('A3:D3')
ws3.cell(row=3, column=1, value='BEREITS KONFIGURIERT (config/ai.php)').font = SUBTITLE_FONT

existing = [
    ['Provider', 'Model-ID', 'Preis (In/Out)', 'Status'],
    ['anthropic', 'claude-sonnet-4-5-20250929', '$3.00 / $15.00', 'Aktuell, aber Sonnet 4.6 verfuegbar'],
    ['anthropic', 'claude-opus-4-20250514', '$15.00 / $75.00', 'Veraltet! Opus 4.6 = $5/$25'],
    ['anthropic', 'claude-haiku-4-5-20251001', '$0.80 / $4.00', 'Preis stimmt nicht: offiziell $1.00/$5.00'],
    ['deepseek', 'deepseek-chat', '$0.14 / $0.28', 'Preis veraltet: V3.2 = $0.28/$0.42'],
    ['deepseek', 'deepseek-reasoner', '$0.55 / $2.19', 'Preis veraltet: V3.2 = $0.28/$0.42'],
    ['openai', 'gpt-4o', '$2.50 / $10.00', 'Korrekt, aber GPT-5 verfuegbar'],
    ['openai', 'gpt-4o-mini', '$0.15 / $0.60', 'Korrekt'],
    ['mistral', 'mistral-large-latest', '$2.00 / $6.00', 'Veraltet! Large 3 = $0.50/$1.50'],
    ['mistral', 'mistral-small-latest', '$0.10 / $0.30', 'Korrekt'],
]

for i, e in enumerate(existing):
    r = 5 + i
    for j, v in enumerate(e):
        cell = ws3.cell(row=r, column=j + 1, value=v)
        cell.alignment = Alignment(vertical='center', wrap_text=True)
        cell.border = thin_border
        if i == 0:
            cell.font = HEADER_FONT
            cell.fill = HEADER_FILL
        else:
            cell.font = DATA_FONT
            if j == 3 and ('Veraltet' in v or 'stimmt nicht' in v or 'veraltet' in v):
                cell.fill = BAD_FILL
                cell.font = Font(name='Arial', bold=True, size=9, color='9C0006')
            elif j == 3 and 'verfuegbar' in v:
                cell.fill = WARN_FILL

ws3.merge_cells('A17:D17')
ws3.cell(row=17, column=1, value='EMPFOHLENE NEUE MODELLE').font = SUBTITLE_FONT

new_models = [
    ['Provider', 'Model-ID', 'Preis (In/Out)', 'Begruendung'],
    ['anthropic', 'claude-sonnet-4-6', '$3.00 / $15.00', 'Neustes Sonnet, Opus-Niveau bei Sonnet-Preis'],
    ['anthropic', 'claude-opus-4-6', '$5.00 / $25.00', 'Neustes Opus, 1M Kontext beta, 67% guenstiger als Opus 4'],
    ['openai', 'gpt-5', '$1.25 / $10.00', 'Flagship, natives JSON-Schema, 400K Kontext'],
    ['openai', 'gpt-4.1', '$2.00 / $8.00', 'Starkes Allround-Modell mit 1M Kontext'],
    ['openai', 'gpt-4.1-mini', '$0.40 / $1.60', 'Budget-Option mit 1M Kontext'],
    ['mistral', 'mistral-large-3 (latest)', '$0.50 / $1.50', 'Neustes Large, 80% guenstiger! EU-konform'],
    ['mistral', 'mistral-medium-3-1-25-08', '$0.40 / $2.00', 'Gutes Preis-Leistung, EU-konform'],
]

for i, n in enumerate(new_models):
    r = 19 + i
    for j, v in enumerate(n):
        cell = ws3.cell(row=r, column=j + 1, value=v)
        cell.alignment = Alignment(vertical='center', wrap_text=True)
        cell.border = thin_border
        if i == 0:
            cell.font = HEADER_FONT
            cell.fill = HEADER_FILL
        else:
            cell.font = DATA_FONT
            if i <= 2:
                cell.fill = TOP_PICK_FILL

ws3.column_dimensions['A'].width = 14
ws3.column_dimensions['B'].width = 32
ws3.column_dimensions['C'].width = 20
ws3.column_dimensions['D'].width = 50

for r in range(6, 15):
    ws3.row_dimensions[r].height = 25
for r in range(20, 27):
    ws3.row_dimensions[r].height = 30

output_path = '/sessions/affectionate-hopeful-lovelace/mnt/venditorix/docs/ki-modelle-marktanalyse-venditorix.xlsx'
wb.save(output_path)
print(f"Saved to {output_path}")
