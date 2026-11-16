import http from 'k6/http';
import { check, fail, sleep } from 'k6';

const base = 'http://127.0.0.1:8011';
const producto = __ENV.PRODUCTO_ID;
const programa = __ENV.PROGRAMA_ID;
const rutUsuario = __ENV.CESFAM_RUT;
const password = __ENV.CESFAM_PASSWORD;

export const options = {
    vus: 20,
    duration: '1m',
    noCookiesReset: true,
    thresholds: {
        'http_req_duration{flujo:mostrador}': ['p(95)<3000'],
        checks: ['rate==1'],
        http_req_failed: ['rate<0.01'],
    },
};

function token(response) {
    const value = response.html().find('input[name="_token"]').first().attr('value');
    if (!value) fail('No se encontró el token CSRF; revisa que la página haya cargado.');
    return value;
}

export default function () {
    if (!producto || !programa || !rutUsuario || !password) {
        fail('Configura PRODUCTO_ID, PROGRAMA_ID, CESFAM_RUT y CESFAM_PASSWORD.');
    }
    const tags = { flujo: 'mostrador' };
    if (__ITER === 0) {
        const login = http.get(`${base}/login`, { tags });
        const ingreso = http.post(`${base}/login`, {
            _token: token(login), rut: rutUsuario, password,
        }, { redirects: 0, tags });
        if (!check(ingreso, { 'inicio de sesión redirige al dashboard': r => r.status === 302 && (r.headers.Location || '').includes('/dashboard') })) {
            fail('No se inició sesión; revisa la cuenta ficticia.');
        }
    }
    const inicio = http.get(`${base}/mostrador`, { tags });
    if (!check(inicio, { 'mostrador accesible': r => r.status === 200 && r.body.includes('Dispensación en mostrador') })) fail('No se abrió Mostrador.');
    const buscar = http.post(`${base}/mostrador/buscar`, {
        _token: token(inicio), rut: '12345678-5',
    }, { redirects: 0, tags });
    if (!check(buscar, { 'búsqueda del paciente aceptada': r => r.status === 302 })) fail('Falló la búsqueda del paciente ficticio.');
    const formulario = http.get(`${base}/mostrador`, { tags });
    const doc = formulario.html();
    const paciente = doc.find('input[name="paciente_id"]').first().attr('value');
    const solicitud = doc.find('input[name="solicitud_id"]').first().attr('value');
    const receta = doc.find('select[name="receta_id"] option[value]:not([value=""])').first().attr('value');
    const establecimiento = doc.find('select[name="establecimiento_id"] option[value]:not([value=""])').first().attr('value');
    if (!paciente || !solicitud || !receta || !establecimiento) fail('Faltan los datos de muestra o la receta no está disponible.');
    const entrega = http.post(`${base}/mostrador`, {
        _token: token(formulario), paciente_id: paciente, solicitud_id: solicitud,
        receta_id: receta, establecimiento_id: establecimiento,
        'lineas[0][producto_id]': producto, 'lineas[0][programa_id]': programa,
        'lineas[0][cantidad]': '1',
    }, { redirects: 0, tags });
    const destino = entrega.headers.Location || '';
    if (!check(entrega, { 'dispensación registrada': r => r.status === 302 && /\/mostrador\/\d+$/.test(destino) })) fail('La dispensación fue rechazada; revisa stock, cuota y receta de la copia.');
    const detalle = http.get(destino.startsWith('http') ? destino : `${base}${destino}`, { tags });
    if (!check(detalle, { 'entrega confirmada y comprobante simulado': r => r.status === 200 && r.body.includes('Dispensación confirmada') && r.body.includes('Comprobante simulado') })) fail('La entrega no quedó confirmada.');
    sleep(1);
}
