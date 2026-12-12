# Cadastra dados ficticios para apresentacao. Sistema precisa estar rodando.
# Uso (PowerShell, dentro da pasta do projeto): .\scripts\dados-exemplo.ps1
$ErrorActionPreference = 'Stop'
$Api = if ($env:API_BASE_URL) { $env:API_BASE_URL } else { 'http://localhost:8081' }

function Dia([int]$deslocamento) {
    (Get-Date).AddDays($deslocamento).ToString('yyyy-MM-dd')
}

function Criar-Leitor($dados) {
    try {
        $criado = Invoke-RestMethod -Method Post -Uri "$Api/leitores" `
            -ContentType 'application/json' -Body ($dados | ConvertTo-Json)
        Write-Host "Leitor criado: $($dados.nome)"
        return $criado.data.id
    } catch {
        # Ja existe (CPF duplicado): busca o id para reaproveitar.
        $busca = Invoke-RestMethod -Uri "$Api/leitores?busca=$($dados.cpf)"
        if ($busca.data.Count -gt 0) {
            Write-Host "Leitor ja existia: $($dados.nome)"
            return $busca.data[0].id
        }
        throw
    }
}

function Criar-Emprestimo($dados) {
    try {
        Invoke-RestMethod -Method Post -Uri "$Api/emprestimos" `
            -ContentType 'application/json' -Body ($dados | ConvertTo-Json) | Out-Null
        Write-Host "Emprestimo criado: $($dados.titulo) ($($dados.status))"
    } catch {
        Write-Host "Emprestimo ja existia ou foi recusado: $($dados.titulo)"
    }
}

$maria = Criar-Leitor @{
    nome = 'Maria da Silva'; cpf = '52998224725'; data_nascimento = '1990-05-10'
    telefone = '62999990000'; email = 'maria@exemplo.com'; cidade = 'Goiania'
}
$joao = Criar-Leitor @{
    nome = 'Joao Pereira'; cpf = '11144477735'; data_nascimento = '1985-03-22'
    telefone = '62988880000'; email = 'joao@exemplo.com'; cidade = 'Anapolis'
}

# Um vencendo em 3 dias, um atrasado e um ja devolvido: o painel mostra os tres.
Criar-Emprestimo @{
    leitor_id = $maria; titulo = 'Dom Casmurro'; autor = 'Machado de Assis'
    data_retirada = Dia -12; data_devolucao_prevista = Dia 3; status = 'emprestado'
}
Criar-Emprestimo @{
    leitor_id = $joao; titulo = 'O Cortico'; autor = 'Aluisio Azevedo'
    data_retirada = Dia -20; data_devolucao_prevista = Dia -5; status = 'emprestado'
}
Criar-Emprestimo @{
    leitor_id = $maria; titulo = 'Capitaes da Areia'; autor = 'Jorge Amado'
    data_retirada = Dia -25; data_devolucao_prevista = Dia -10; status = 'devolvido'
    data_devolucao_real = Dia -11
}

Write-Host 'Pronto. Abra http://localhost:8080 e veja o painel.'
