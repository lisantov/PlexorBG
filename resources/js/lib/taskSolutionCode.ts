export function normalizeParameters(parameters: string): string {
    const trimmed = parameters.trim();
    return trimmed === '' ? 'input' : trimmed;
}

export function openingLine(parameters: string): string {
    return `export function solve(${normalizeParameters(parameters)}) {`;
}

export function closingLine(): string {
    return '}';
}

export function assemble(parameters: string, body: string): string {
    const trimmedBody = body.trim();

    return `${openingLine(parameters)}\n${trimmedBody}\n${closingLine()}\n`;
}