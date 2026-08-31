export function getRatingColorClasses(rating: number) {
    const map: Record<number, string> = {
        5: 'text-green-500',   // verde encendido
        4: 'text-green-700',   // verde apagado
        3: 'text-orange-500',  // naranja
        2: 'text-yellow-500',  // amarillo
        1: 'text-red-500',     // rojo
    };
    return map[Math.round(rating)] ?? map[1];
}