import * as THREE from 'three';
import { OrbitControls } from 'three/addons/controls/OrbitControls.js';

const VISUAL_SCALE = 50;

let ROW_DEPTH_OFFSET = 0.28;
let ROW_OFFSET_X = 0.0;
let ROW_OFFSET_Y = 1.71;
let ROW_GAP_Y = 0.3;
let ROW_BOTTOM_Z = 0.5;

let PAIR_SPACING_MULTIPLIER = -0.2;
let PAIR_OFFSET_Z = 2.7;

let FABRIC_ROT_X = 0;
let FABRIC_ROT_Y = 0;
let FABRIC_ROT_Z = 0;

let scene, camera, renderer, controls;
let currentStructure = null;
let animationId = null;
let lastFabricParams = null;

// ============================================================================
// УЛУЧШЕННЫЕ ТЕКСТУРЫ ДЛЯ 16 ТИПОВ ПРЯЖИ
// ============================================================================

function createYarnTexture(type, colorHex) {
    const canvas = document.createElement('canvas');
    canvas.width = 1024;
    canvas.height = 1024;
    const ctx = canvas.getContext('2d');
    
    const baseColor = new THREE.Color(colorHex);
    ctx.fillStyle = `rgb(${Math.floor(baseColor.r * 255)}, ${Math.floor(baseColor.g * 255)}, ${Math.floor(baseColor.b * 255)})`;
    ctx.fillRect(0, 0, 1024, 1024);
    
    switch(type) {
        case 'option1':  addCottonTexture(ctx, 1024, 1024, baseColor); break;
        case 'option2':  addWoolTexture(ctx, 1024, 1024, baseColor); break;
        case 'option3':  addPANTexture(ctx, 1024, 1024, baseColor); break;
        case 'option4':  addViscoseTexture(ctx, 1024, 1024, baseColor); break;
        case 'option5':  addCuprammoniumTexture(ctx, 1024, 1024, baseColor); break;
        case 'option6':  addAcetateTexture(ctx, 1024, 1024, baseColor); break;
        case 'option7':  addPolyamideTexture(ctx, 1024, 1024, baseColor); break;
        case 'option8':  addPolyesterTexture(ctx, 1024, 1024, baseColor); break;
        case 'option9':  addTriacetateTexture(ctx, 1024, 1024, baseColor); break;
        case 'option10': addPANFiberTexture(ctx, 1024, 1024, baseColor); break;
        case 'option11': addPolyurethaneTexture(ctx, 1024, 1024, baseColor); break;
        case 'option12': addPolypropyleneTexture(ctx, 1024, 1024, baseColor); break;
        case 'option13': addPVCTexture(ctx, 1024, 1024, baseColor); break;
        case 'option14': addSpandexTexture(ctx, 1024, 1024, baseColor); break;
        case 'option15': addTexturedElasticTexture(ctx, 1024, 1024, baseColor); break;
        case 'option16': addTexturedPolyesterTexture(ctx, 1024, 1024, baseColor); break;
        default:         addCottonTexture(ctx, 1024, 1024, baseColor);
    }
    
    const texture = new THREE.CanvasTexture(canvas);
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;
    texture.repeat.set(8, 4);
    texture.anisotropy = 8;
    
    return texture;
}

function addCottonTexture(ctx, width, height, baseColor) {
    addFiberNoise(ctx, width, height, baseColor, 0.25, 3);
    addFineLines(ctx, width, height, 0.35, 2);
    addMicroDetails(ctx, width, height);
}

function addWoolTexture(ctx, width, height, baseColor) {
    addFiberNoise(ctx, width, height, baseColor, 0.35, 6);
    addWoolFibers(ctx, width, height, baseColor, 0.6);
    addIrregularities(ctx, width, height, 0.3);
    addWoolCurl(ctx, width, height);
}

function addPANTexture(ctx, width, height, baseColor) {
    addSmoothSurface(ctx, width, height, baseColor, 0.10);
    addFineLines(ctx, width, height, 0.20, 2);
    addMicroDetails(ctx, width, height);
}

function addViscoseTexture(ctx, width, height, baseColor) {
    addSemiGloss(ctx, width, height, baseColor, 0.3);
    addSubtleSheen(ctx, width, height, 0.15);
    addFineLines(ctx, width, height, 0.15, 1);
}

function addCuprammoniumTexture(ctx, width, height, baseColor) {
    addHighGloss(ctx, width, height, baseColor, 0.4);
    addSilkLikeSheen(ctx, width, height, 0.2);
    addFineLines(ctx, width, height, 0.10, 1);
}

function addAcetateTexture(ctx, width, height, baseColor) {
    addGlossySurface(ctx, width, height, baseColor, 0.35);
    addFineLines(ctx, width, height, 0.20, 2);
}

function addPolyamideTexture(ctx, width, height, baseColor) {
    addSmoothSurface(ctx, width, height, baseColor, 0.10);
    addSyntheticLines(ctx, width, height, 0.20);
    addMicroDetails(ctx, width, height);
}

function addPolyesterTexture(ctx, width, height, baseColor) {
    addSmoothSurface(ctx, width, height, baseColor, 0.12);
    addFineLines(ctx, width, height, 0.25, 2);
    addMicroDetails(ctx, width, height);
}

function addTriacetateTexture(ctx, width, height, baseColor) {
    addHighGloss(ctx, width, height, baseColor, 0.35);
    addSubtleSheen(ctx, width, height, 0.15);
    addFineLines(ctx, width, height, 0.12, 1);
}

function addPANFiberTexture(ctx, width, height, baseColor) {
    addSmoothSurface(ctx, width, height, baseColor, 0.10);
    addFineLines(ctx, width, height, 0.20, 2);
}

function addPolyurethaneTexture(ctx, width, height, baseColor) {
    addElasticSurface(ctx, width, height, baseColor, 0.12);
    addSubtleSheen(ctx, width, height, 0.15);
    addFineLines(ctx, width, height, 0.10, 1);
}

function addPolypropyleneTexture(ctx, width, height, baseColor) {
    addSmoothSurface(ctx, width, height, baseColor, 0.10);
    addFineLines(ctx, width, height, 0.20, 2);
}

function addPVCTexture(ctx, width, height, baseColor) {
    addPlasticSurface(ctx, width, height, baseColor, 0.12);
    addFineLines(ctx, width, height, 0.25, 2);
}

function addSpandexTexture(ctx, width, height, baseColor) {
    addElasticSurface(ctx, width, height, baseColor, 0.10);
    addHighGloss(ctx, width, height, baseColor, 0.25);
    addFineLines(ctx, width, height, 0.10, 1);
}

function addTexturedElasticTexture(ctx, width, height, baseColor) {
    addFiberNoise(ctx, width, height, baseColor, 0.30, 5);
    addBulkTexture(ctx, width, height, baseColor, 0.4);
    addCrimpEffect(ctx, width, height, 0.3);
    addWoolFibers(ctx, width, height, baseColor, 0.3);
}

function addTexturedPolyesterTexture(ctx, width, height, baseColor) {
    addFiberNoise(ctx, width, height, baseColor, 0.25, 4);
    addBulkTexture(ctx, width, height, baseColor, 0.35);
    addFineLines(ctx, width, height, 0.25, 2);
    addMicroDetails(ctx, width, height);
}

// ============================================================================
// ВСПОМОГАТЕЛЬНЫЕ ФУНКЦИИ
// ============================================================================

function addMicroDetails(ctx, width, height) {
    const imageData = ctx.getImageData(0, 0, width, height);
    const data = imageData.data;
    
    for (let y = 0; y < height; y += 2) {
        for (let x = 0; x < width; x += 2) {
            const i = (y * width + x) * 4;
            const value = Math.sin(x * 0.3 + y * 0.15) * 20 + Math.cos(x * 0.1 - y * 0.2) * 15;
            data[i] = Math.max(0, Math.min(255, data[i] + value));
            data[i+1] = Math.max(0, Math.min(255, data[i+1] + value * 0.8));
            data[i+2] = Math.max(0, Math.min(255, data[i+2] + value * 0.5));
        }
    }
    ctx.putImageData(imageData, 0, 0);
}

function addWoolCurl(ctx, width, height) {
    ctx.strokeStyle = 'rgba(255, 255, 255, 0.10)';
    ctx.lineWidth = 1.5;
    
    for (let i = 0; i < width * 0.15; i++) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        ctx.beginPath();
        ctx.moveTo(x, y);
        const segments = 15 + Math.random() * 20;
        for (let t = 0; t < segments; t++) {
            ctx.lineTo(
                x + t * 2 + Math.sin(t * 0.5 + i) * 5,
                y + Math.sin(t * 0.3 + i * 0.7) * 4
            );
        }
        ctx.stroke();
    }
}

function addFiberNoise(ctx, width, height, baseColor, intensity, grainSize) {
    const imageData = ctx.getImageData(0, 0, width, height);
    const data = imageData.data;
    
    for (let i = 0; i < data.length; i += 4) {
        const noise = (Math.random() - 0.5) * intensity * 255;
        data[i] = Math.max(0, Math.min(255, data[i] + noise));
        data[i+1] = Math.max(0, Math.min(255, data[i+1] + noise));
        data[i+2] = Math.max(0, Math.min(255, data[i+2] + noise));
    }
    ctx.putImageData(imageData, 0, 0);
}

function addFineLines(ctx, width, height, opacity, lineWidth) {
    ctx.strokeStyle = `rgba(255, 255, 255, ${opacity})`;
    ctx.lineWidth = lineWidth;
    
    const step = 5 + Math.random() * 3;
    for (let y = 0; y < height; y += step) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(width, y);
        ctx.stroke();
    }
}

function addWoolFibers(ctx, width, height, baseColor, density) {
    ctx.strokeStyle = `rgba(255, 255, 255, ${density * 0.35})`;
    ctx.lineWidth = 1.5;
    
    for (let i = 0; i < width * height * density * 0.0015; i++) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        const length = Math.random() * 30 + 10;
        const angle = Math.random() * Math.PI * 2;
        
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + Math.cos(angle) * length, y + Math.sin(angle) * length);
        ctx.stroke();
    }
}

function addIrregularities(ctx, width, height, density) {
    for (let i = 0; i < width * height * density * 0.0002; i++) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        const radius = Math.random() * 4 + 1;
        
        ctx.beginPath();
        ctx.arc(x, y, radius, 0, Math.PI * 2);
        ctx.fillStyle = `rgba(0, 0, 0, ${0.15 + Math.random() * 0.2})`;
        ctx.fill();
    }
}

function addSmoothSurface(ctx, width, height, baseColor, roughness) {
    const gradient = ctx.createLinearGradient(0, 0, 0, height);
    gradient.addColorStop(0, `rgba(255, 255, 255, ${roughness})`);
    gradient.addColorStop(0.5, `rgba(255, 255, 255, ${roughness * 0.3})`);
    gradient.addColorStop(1, `rgba(0, 0, 0, ${roughness * 0.5})`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, width, height);
}

function addSemiGloss(ctx, width, height, baseColor, intensity) {
    const gradient = ctx.createLinearGradient(0, 0, width, height);
    gradient.addColorStop(0, `rgba(255, 255, 255, ${intensity})`);
    gradient.addColorStop(0.5, `rgba(255, 255, 255, ${intensity * 0.3})`);
    gradient.addColorStop(1, `rgba(255, 255, 255, ${intensity * 0.5})`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, width, height);
}

function addHighGloss(ctx, width, height, baseColor, intensity) {
    const gradient = ctx.createLinearGradient(0, 0, width, height);
    gradient.addColorStop(0, `rgba(255, 255, 255, ${intensity})`);
    gradient.addColorStop(0.3, `rgba(255, 255, 255, ${intensity * 0.6})`);
    gradient.addColorStop(0.5, `rgba(255, 255, 255, ${intensity * 0.2})`);
    gradient.addColorStop(1, `rgba(255, 255, 255, ${intensity * 0.4})`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, width, height);
}

function addGlossySurface(ctx, width, height, baseColor, intensity) {
    addHighGloss(ctx, width, height, baseColor, intensity);
}

function addSubtleSheen(ctx, width, height, intensity) {
    const gradient = ctx.createLinearGradient(0, 0, width, 0);
    gradient.addColorStop(0, `rgba(255, 255, 255, 0)`);
    gradient.addColorStop(0.5, `rgba(255, 255, 255, ${intensity})`);
    gradient.addColorStop(1, `rgba(255, 255, 255, 0)`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, width, height * 0.6);
}

function addSilkLikeSheen(ctx, width, height, intensity) {
    const gradient = ctx.createLinearGradient(0, 0, width, height);
    gradient.addColorStop(0, `rgba(255, 255, 255, ${intensity})`);
    gradient.addColorStop(0.5, `rgba(255, 255, 255, ${intensity * 0.2})`);
    gradient.addColorStop(1, `rgba(255, 255, 255, ${intensity * 0.7})`);
    ctx.fillStyle = gradient;
    ctx.fillRect(0, 0, width, height);
}

function addSyntheticLines(ctx, width, height, opacity) {
    ctx.strokeStyle = `rgba(255, 255, 255, ${opacity})`;
    ctx.lineWidth = 1.5;
    
    for (let y = 0; y < height; y += 6 + Math.random() * 4) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        ctx.lineTo(width, y);
        ctx.stroke();
    }
}

function addElasticSurface(ctx, width, height, baseColor, roughness) {
    addSmoothSurface(ctx, width, height, baseColor, roughness);
    ctx.strokeStyle = `rgba(255, 255, 255, 0.06)`;
    ctx.lineWidth = 1;
    for (let y = 0; y < height; y += 3) {
        ctx.beginPath();
        ctx.moveTo(0, y);
        for (let x = 0; x < width; x += 8) {
            ctx.lineTo(x, y + Math.sin(x * 0.15 + y * 0.05) * 3);
        }
        ctx.stroke();
    }
}

function addPlasticSurface(ctx, width, height, baseColor, roughness) {
    addSmoothSurface(ctx, width, height, baseColor, roughness);
    addHighGloss(ctx, width, height, baseColor, roughness * 2);
}

function addBulkTexture(ctx, width, height, baseColor, density) {
    ctx.strokeStyle = `rgba(255, 255, 255, ${density * 0.25})`;
    ctx.lineWidth = 2.5;
    
    for (let i = 0; i < width * height * density * 0.0008; i++) {
        const x = Math.random() * width;
        const y = Math.random() * height;
        const length = Math.random() * 40 + 15;
        const angle = Math.random() * Math.PI * 2;
        
        ctx.beginPath();
        ctx.moveTo(x, y);
        ctx.lineTo(x + Math.cos(angle) * length, y + Math.sin(angle) * length);
        ctx.stroke();
    }
}

function addCrimpEffect(ctx, width, height, intensity) {
    ctx.strokeStyle = `rgba(0, 0, 0, ${intensity * 0.12})`;
    ctx.lineWidth = 1.5;
    
    for (let y = 0; y < height; y += 8) {
        ctx.beginPath();
        for (let x = 0; x < width; x += 4) {
            const yOffset = Math.sin(x * 0.25 + y * 0.05) * 4 + Math.cos(x * 0.15) * 2;
            if (x === 0) ctx.moveTo(x, y + yOffset);
            else ctx.lineTo(x, y + yOffset);
        }
        ctx.stroke();
    }
}

// ============================================================================
// УЛУЧШЕННАЯ НОРМАЛЬНАЯ КАРТА
// ============================================================================

function createNormalMap(type) {
    const canvas = document.createElement('canvas');
    canvas.width = 512;
    canvas.height = 512;
    const ctx = canvas.getContext('2d');
    
    const roughness = getRoughnessForType(type);
    const intensity = Math.max(roughness * 2.5, 0.4);
    
    const imageData = ctx.createImageData(512, 512);
    const data = imageData.data;
    
    for (let y = 0; y < 512; y++) {
        for (let x = 0; x < 512; x++) {
            const i = (y * 512 + x) * 4;
            
            const noise1 = Math.sin(x * 0.04 + y * 0.025) * 0.5 + 0.5;
            const noise2 = Math.sin(x * 0.06 - y * 0.04) * 0.5 + 0.5;
            const noise3 = Math.sin(x * 0.1 + y * 0.08) * 0.5 + 0.5;
            const noise4 = (Math.random() - 0.5) * intensity * 0.5;
            
            const combined = (noise1 * 0.4 + noise2 * 0.3 + noise3 * 0.2 + noise4 * 0.1);
            const nx = (combined - 0.5) * intensity * 1.2;
            const ny = (combined * 0.7 - 0.35) * intensity * 1.0;
            
            data[i] = Math.max(0, Math.min(255, 128 + nx * 255));
            data[i+1] = Math.max(0, Math.min(255, 128 + ny * 255));
            data[i+2] = Math.max(0, Math.min(255, 128 + (nx + ny) * 0.6 * 255));
            data[i+3] = 255;
        }
    }
    
    ctx.putImageData(imageData, 0, 0);
    
    const texture = new THREE.CanvasTexture(canvas);
    texture.wrapS = THREE.RepeatWrapping;
    texture.wrapT = THREE.RepeatWrapping;
    texture.repeat.set(6, 3);
    texture.anisotropy = 4;
    
    return texture;
}

function getRoughnessForType(type) {
    const roughnessMap = {
        'option1': 0.45, 'option2': 0.65, 'option3': 0.20, 'option4': 0.25,
        'option5': 0.18, 'option6': 0.20, 'option7': 0.15, 'option8': 0.18,
        'option9': 0.18, 'option10': 0.20, 'option11': 0.22, 'option12': 0.15,
        'option13': 0.20, 'option14': 0.12, 'option15': 0.55, 'option16': 0.50
    };
    return roughnessMap[type] || 0.30;
}

// ============================================================================
// УЛУЧШЕННЫЕ ПАРАМЕТРЫ МАТЕРИАЛОВ
// ============================================================================

function getMaterialParamsForType(type) {
    const paramsMap = {
        'option1':  { roughness: 0.85, metalness: 0.0, normalScale: 0.70 },
        'option2':  { roughness: 0.92, metalness: 0.0, normalScale: 0.85 },
        'option3':  { roughness: 0.55, metalness: 0.05, normalScale: 0.55 },
        'option4':  { roughness: 0.60, metalness: 0.08, normalScale: 0.60 },
        'option5':  { roughness: 0.40, metalness: 0.10, normalScale: 0.50 },
        'option6':  { roughness: 0.50, metalness: 0.08, normalScale: 0.55 },
        'option7':  { roughness: 0.40, metalness: 0.05, normalScale: 0.50 },
        'option8':  { roughness: 0.45, metalness: 0.05, normalScale: 0.55 },
        'option9':  { roughness: 0.45, metalness: 0.10, normalScale: 0.55 },
        'option10': { roughness: 0.42, metalness: 0.05, normalScale: 0.55 },
        'option11': { roughness: 0.35, metalness: 0.08, normalScale: 0.50 },
        'option12': { roughness: 0.40, metalness: 0.03, normalScale: 0.50 },
        'option13': { roughness: 0.45, metalness: 0.05, normalScale: 0.55 },
        'option14': { roughness: 0.30, metalness: 0.10, normalScale: 0.45 },
        'option15': { roughness: 0.70, metalness: 0.02, normalScale: 0.75 },
        'option16': { roughness: 0.60, metalness: 0.05, normalScale: 0.70 }
    };
    return paramsMap[type] || paramsMap['option1'];
}

// ============================================================================
// УНИВЕРСАЛЬНАЯ ФУНКЦИЯ СОЗДАНИЯ МАТЕРИАЛА С ФАКТУРОЙ
// ============================================================================

function createYarnMaterial(color, threadType = 'option1') {
    const yarnTexture = createYarnTexture(threadType, color);
    const normalMap = createNormalMap(threadType);
    const params = getMaterialParamsForType(threadType);
    
    const materialParams = {
        color: color,
        map: yarnTexture,
        normalMap: normalMap,
        normalScale: new THREE.Vector2(params.normalScale, params.normalScale),
        roughness: params.roughness,
        metalness: params.metalness,
        side: THREE.DoubleSide
    };
    
    return new THREE.MeshStandardMaterial(materialParams);
}

// ============================================================================
// ГЕОМЕТРИЯ ПЕТЛИ (ОБЩАЯ ДЛЯ ВСЕХ ТИПОВ, БЕЗ ИСКАЖЕНИЙ)
// ============================================================================

function getBaseLoopPoints() {
    const centerX = 525;
    const centerY = 200;
    const centerZ = 30;
    
    return [
        new THREE.Vector3(565.7 - centerX, 124.5 - centerY, 11.5 - centerZ),
        new THREE.Vector3(559.1 - centerX, 128.6 - centerY, 14.0 - centerZ),
        new THREE.Vector3(552.5 - centerX, 134.4 - centerY, 17.0 - centerZ),
        new THREE.Vector3(548.3 - centerX, 141.0 - centerY, 20.0 - centerZ),
        new THREE.Vector3(545.9 - centerX, 147.6 - centerY, 23.0 - centerZ),
        new THREE.Vector3(543.5 - centerX, 156.6 - centerY, 26.5 - centerZ),
        new THREE.Vector3(542.0 - centerX, 165.0 - centerY, 29.0 - centerZ),
        new THREE.Vector3(542.5 - centerX, 173.0 - centerY, 31.0 - centerZ),
        new THREE.Vector3(544.0 - centerX, 181.0 - centerY, 32.5 - centerZ),
        new THREE.Vector3(546.5 - centerX, 189.0 - centerY, 34.5 - centerZ),
        new THREE.Vector3(549.5 - centerX, 197.0 - centerY, 37.0 - centerZ),
        new THREE.Vector3(552.5 - centerX, 205.0 - centerY, 39.5 - centerZ),
        new THREE.Vector3(555.0 - centerX, 213.0 - centerY, 42.0 - centerZ),
        new THREE.Vector3(557.0 - centerX, 221.0 - centerY, 44.5 - centerZ),
        new THREE.Vector3(558.0 - centerX, 229.0 - centerY, 46.5 - centerZ),
        new THREE.Vector3(558.5 - centerX, 237.0 - centerY, 48.5 - centerZ),
        new THREE.Vector3(558.5 - centerX, 245.0 - centerY, 50.0 - centerZ),
        new THREE.Vector3(558.0 - centerX, 253.0 - centerY, 51.0 - centerZ),
        new THREE.Vector3(556.5 - centerX, 261.0 - centerY, 51.5 - centerZ),
        new THREE.Vector3(554.0 - centerX, 268.0 - centerY, 51.5 - centerZ),
        new THREE.Vector3(550.0 - centerX, 274.0 - centerY, 51.0 - centerZ),
        new THREE.Vector3(544.0 - centerX, 279.0 - centerY, 50.0 - centerZ),
        new THREE.Vector3(537.0 - centerX, 282.5 - centerY, 49.0 - centerZ),
        new THREE.Vector3(530.0 - centerX, 284.5 - centerY, 48.0 - centerZ),
        new THREE.Vector3(525.3 - centerX, 285.5 - centerY, 47.5 - centerZ),
        new THREE.Vector3(520.5 - centerX, 284.5 - centerY, 48.0 - centerZ),
        new THREE.Vector3(513.5 - centerX, 282.5 - centerY, 49.0 - centerZ),
        new THREE.Vector3(506.5 - centerX, 279.0 - centerY, 50.0 - centerZ),
        new THREE.Vector3(500.5 - centerX, 274.0 - centerY, 51.0 - centerZ),
        new THREE.Vector3(496.5 - centerX, 268.0 - centerY, 51.5 - centerZ),
        new THREE.Vector3(494.0 - centerX, 261.0 - centerY, 51.5 - centerZ),
        new THREE.Vector3(492.5 - centerX, 253.0 - centerY, 51.0 - centerZ),
        new THREE.Vector3(492.0 - centerX, 245.0 - centerY, 50.0 - centerZ),
        new THREE.Vector3(492.0 - centerX, 237.0 - centerY, 48.5 - centerZ),
        new THREE.Vector3(492.5 - centerX, 229.0 - centerY, 46.5 - centerZ),
        new THREE.Vector3(493.5 - centerX, 221.0 - centerY, 44.5 - centerZ),
        new THREE.Vector3(495.5 - centerX, 213.0 - centerY, 42.0 - centerZ),
        new THREE.Vector3(498.0 - centerX, 205.0 - centerY, 39.5 - centerZ),
        new THREE.Vector3(501.0 - centerX, 197.0 - centerY, 37.0 - centerZ),
        new THREE.Vector3(504.0 - centerX, 189.0 - centerY, 34.5 - centerZ),
        new THREE.Vector3(506.5 - centerX, 181.0 - centerY, 32.5 - centerZ),
        new THREE.Vector3(508.0 - centerX, 173.0 - centerY, 31.0 - centerZ),
        new THREE.Vector3(508.5 - centerX, 165.0 - centerY, 29.0 - centerZ),
        new THREE.Vector3(508.0 - centerX, 156.6 - centerY, 26.5 - centerZ),
        new THREE.Vector3(504.7 - centerX, 147.6 - centerY, 23.0 - centerZ),
        new THREE.Vector3(502.3 - centerX, 141.0 - centerY, 20.0 - centerZ),
        new THREE.Vector3(498.1 - centerX, 134.4 - centerY, 17.0 - centerZ),
        new THREE.Vector3(491.5 - centerX, 128.6 - centerY, 14.0 - centerZ),
        new THREE.Vector3(484.9 - centerX, 124.5 - centerY, 11.5 - centerZ),
    ];
}

function cosineSmooth(t) {
    return (1 - Math.cos(t * Math.PI)) / 2;
}

// ============================================================================
// СОЗДАНИЕ ПЕТЛИ (ЕДИНАЯ ГЕОМЕТРИЯ ДЛЯ ВСЕХ ТИПОВ)
// ============================================================================

function createLoop(d, A, B, offsetX, offsetY, offsetZ, row, col, rowDepthOffset, bottomZ, pileHeight = 0) {
    const basePoints = getBaseLoopPoints();
    const visualA = Math.max(A, 0.3) * VISUAL_SCALE;
    const visualB = Math.max(B, 0.3) * VISUAL_SCALE;
    const visualD = Math.max(d, 0.05) * VISUAL_SCALE;
    const visualPileHeight = pileHeight * VISUAL_SCALE;
    
    const baseWidth = 105.4;
    const baseHeight = 168.2;
    const baseDepth = 44.5;
    
    const NARROW_START = 0.25;
    const NARROW_PEAK = 0.45;
    const NARROW_END = 0.65;
    const NARROW_FACTOR = 0.35;
    
    const scaleX = visualA / baseWidth;
    const scaleY = visualB / baseHeight;
    const scaleZ = visualD / baseDepth * 2.5;
    
    let rowZ = (row % 2 === 0) 
        ? visualD * rowDepthOffset 
        : -visualD * rowDepthOffset;
    
    if (row % 2 === 1) {
        rowZ -= visualD * bottomZ;
    }
    
    const Y_LEG = -82.1;
    const Y_HEAD = 86.1;
    const Y_RANGE = Y_HEAD - Y_LEG;
    
    const scaledPoints = basePoints.map((p, index) => {
        const normY = (p.y - Y_LEG) / Y_RANGE;
        let z = p.z * scaleZ + rowZ + offsetZ;
        let currentScaleX = scaleX;
        
        // Ворс: дополнительное смещение по Z для плюшевой нити
        if (pileHeight > 0 && normY > 0.7) {
            const t = (normY - 0.7) / 0.3;
            z -= visualPileHeight * t;
        }
        
        // Модификация Z (глубина)
        if (row > 1) {
            if (normY > 0.62) {
                const t = (normY - 0.62) / 0.38;
                const smoothT = t * t * t;
                z += visualD * 0.8 * smoothT;
            } else if (normY > 0.15) {
                const t = (normY - 0.15) / (0.62 - 0.15);
                z -= visualD * 0.65 * Math.sin(t * Math.PI);
            } else {
                const t = 1.0 - normY / 0.15;
                z += visualD * 0.5 * t;
            }
        }
        
        // Сужение (единое для всех типов)
        if (normY >= NARROW_START && normY <= NARROW_END) {
            const isFirstLeg = index < 3;
            const isLastLeg = index >= basePoints.length - 3;
            
            if (!isFirstLeg && !isLastLeg) {
                let t;
                if (normY <= NARROW_PEAK) {
                    t = (normY - NARROW_START) / (NARROW_PEAK - NARROW_START);
                } else {
                    t = 1.0 - (normY - NARROW_PEAK) / (NARROW_END - NARROW_PEAK);
                }
                
                const smoothedT = cosineSmooth(t);
                const narrowFactor = 1.0 - (1.0 - NARROW_FACTOR) * smoothedT;
                currentScaleX = scaleX * narrowFactor;
            }
        }
        
        return new THREE.Vector3(
            p.x * currentScaleX + offsetX,
            -p.y * scaleY + offsetY,
            z
        );
    });
    
    const curve = new THREE.CatmullRomCurve3(scaledPoints, false, 'centripetal', 0.12);
    return new THREE.TubeGeometry(curve, 200, visualD * 0.22, 14, false);
}

// ============================================================================
// СОЗДАНИЕ ТКАНИ
// ============================================================================

function createFabricGeometry(d, A, B, rows, cols, rowDepthOffset, rowOffsetX, rowOffsetY, rowGapY, bottomZ, pairSpacingMM, pairOffsetZ, weaving, threadType, pileHeight = 0, T = 20) {
    const group = new THREE.Group();
    const visualA = Math.max(A, 0.3) * VISUAL_SCALE;
    const visualB = Math.max(B, 0.3) * VISUAL_SCALE;
    const visualD = Math.max(d, 0.05) * VISUAL_SCALE;
    
    const colSpacing = visualA * 0.75;
    const innerSpacing = visualB * (1 + rowGapY);
    const betweenPairsSpacing = pairSpacingMM !== undefined 
        ? pairSpacingMM * VISUAL_SCALE
        : innerSpacing * 1.5;
    
    const shiftX = rowOffsetX * visualA;
    const shiftY = rowOffsetY * visualB;
    
    const pairZOffset = (pairOffsetZ * Math.sqrt(T) * 0.034 || 0) * VISUAL_SCALE;

    const RED_COLOR = 0xDC143C;
    const BLUE_COLOR = 0x3366CC;
    const BEIGE_COLOR = 0xD2B48C;
    
    const redMaterial = createYarnMaterial(RED_COLOR, threadType);
    const blueMaterial = createYarnMaterial(BLUE_COLOR, threadType);
    const beigeMaterial = createYarnMaterial(BEIGE_COLOR, threadType);
    
    const mainColor = getThreadColor(threadType);
    const mainMaterial = createYarnMaterial(mainColor, threadType);

    let currentY = 0;
    let pairCounter = 0;
    
    for (let row = 0; row < rows; row++) {
        const visualRowIndex = row - 2;
        if (visualRowIndex < 0) continue;
        
        const isOdd = visualRowIndex % 2 === 1;
        const isEven = !isOdd;
        const pairIndex = Math.floor(visualRowIndex / 2);
        
        if (visualRowIndex === 0) {
            currentY = 0;
        } else if (isEven && visualRowIndex > 0) {
            currentY -= betweenPairsSpacing;
            pairCounter++;
        } else if (isOdd) {
            currentY -= innerSpacing;
        }
        
        const offsetY = currentY + (isOdd ? shiftY : 0);
        const currentPairZOffset = pairIndex * pairZOffset;
        
        for (let col = 0; col < cols; col++) {
            const offsetX = (col - cols/2) * colSpacing + (isOdd ? shiftX : 0);
            
            if (weaving === 'plush') {
                // Ворсовая нить (красная) — с ворсом
                const pileLoopGeometry = createLoop(
                    d, A, B, offsetX, offsetY, currentPairZOffset,
                    row, col, rowDepthOffset, bottomZ, pileHeight
                );
                const pileMesh = new THREE.Mesh(pileLoopGeometry, redMaterial);
                pileMesh.castShadow = true;
                pileMesh.receiveShadow = true;
                group.add(pileMesh);
                
                // Грунтовая нить (синяя) — без ворса
                const groundLoopGeometry = createLoop(
                    d, A, B, offsetX, offsetY, currentPairZOffset,
                    row, col, rowDepthOffset, bottomZ, 0
                );
                const groundMesh = new THREE.Mesh(groundLoopGeometry, blueMaterial);
                groundMesh.position.z = -visualD * 0.5;
                groundMesh.castShadow = true;
                groundMesh.receiveShadow = true;
                group.add(groundMesh);
                
            } else if (weaving === 'plated') {
                const loopGeometry = createLoop(
                    d, A, B, offsetX, offsetY, currentPairZOffset,
                    row, col, rowDepthOffset, bottomZ, 0
                );
                
                const faceMesh = new THREE.Mesh(loopGeometry, redMaterial);
                faceMesh.castShadow = true;
                faceMesh.receiveShadow = true;
                group.add(faceMesh);
                
                const backMesh = new THREE.Mesh(loopGeometry, beigeMaterial);
                backMesh.position.z = -visualD * 0.3;
                backMesh.castShadow = true;
                backMesh.receiveShadow = true;
                group.add(backMesh);
                
            } else {
                const loopGeometry = createLoop(
                    d, A, B, offsetX, offsetY, currentPairZOffset,
                    row, col, rowDepthOffset, bottomZ, 0
                );
                const mesh = new THREE.Mesh(loopGeometry, mainMaterial);
                mesh.castShadow = true;
                mesh.receiveShadow = true;
                group.add(mesh);
            }
        }
    }
    
    return group;
}

function getThreadColor(type) {
    const colorMap = {
        'option1': 0x8B6F47, 'option2': 0xDAA520, 'option3': 0x4A4A4A,
        'option4': 0xC4A57B, 'option5': 0x8B4513, 'option6': 0x696969,
        'option7': 0x2563EB, 'option8': 0x166534, 'option9': 0x7C3AED,
        'option10': 0x475569, 'option11': 0xEA580C, 'option12': 0x92400E,
        'option13': 0x166534, 'option14': 0xDB2777, 'option15': 0x57534B,
        'option16': 0x6B21A8, 'default': 0x785B44
    };
    return colorMap[type] || colorMap['default'];
}

function initScene() {
    scene = new THREE.Scene();
    scene.background = new THREE.Color(0xf3f3f3);
    camera = new THREE.PerspectiveCamera(45, window.innerWidth / window.innerHeight, 0.1, 2000);
    camera.position.set(0, 5, 1000);
    camera.lookAt(0, 0, 0);

    renderer = new THREE.WebGLRenderer({ 
        antialias: true,
        preserveDrawingBuffer: true
    });
    renderer.setSize(window.innerWidth, window.innerHeight);
    renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    document.body.appendChild(renderer.domElement);

    window.__getRenderer = function() {
        return renderer;
    };

    const ambient = new THREE.AmbientLight(0xffffff, 0.75);
    scene.add(ambient);

    const dir = new THREE.DirectionalLight(0xffffff, 1.15);
    dir.position.set(20, 35, 25);
    dir.castShadow = true;
    dir.shadow.mapSize.set(2048, 2048);
    scene.add(dir);

    const fill = new THREE.DirectionalLight(0xffffff, 0.35);
    fill.position.set(-15, 12, -12);
    scene.add(fill);
    
    const backLight = new THREE.DirectionalLight(0xffffff, 0.5);
    backLight.position.set(0, 10, -20);
    scene.add(backLight);

    controls = new OrbitControls(camera, renderer.domElement);
    controls.enableDamping = true;
    controls.dampingFactor = 0.06;
    controls.target.set(0, 0, 0);
    controls.rotateSpeed = 1.2;
    controls.zoomSpeed = 1.2;

    window.__getScene = function() { return scene; };
    window.__getCamera = function() { return camera; };
    window.__getRenderer = function() { return renderer; };
}

async function createFabricFromData() {
    try {
        const urlParams = new URLSearchParams(window.location.search);
        const calcId = urlParams.get('id');
        const apiUrl = calcId ? `api.php?id=${encodeURIComponent(calcId)}` : 'api.php';

        const response = await fetch(apiUrl);
        const result = await response.json();
        
        if (!result.success) throw new Error('Нет данных');
        
        const data = result.data;
        const { d, A, B, weaving, type, V, T } = data;
        
        const paramsDiv = document.getElementById('params');
        if (paramsDiv) {
            const typeNames = {
                'option1': 'Хлопок', 'option2': 'Шерсть', 'option3': 'Полиакрилонитрил',
                'option4': 'Вискоза', 'option5': 'Медноаммиачная', 'option6': 'Ацетат',
                'option7': 'Полиамид', 'option8': 'Лавсан', 'option9': 'Триацетат',
                'option10': 'ПАН нити', 'option11': 'Полиуретан', 'option12': 'Полипропилен',
                'option13': 'ПВХ', 'option14': 'Спандекс', 'option15': 'Текст. эластик',
                'option16': 'Текст. полиэфир', 'default': 'Пряжа'
            };
            const weavingNames = {
                'cool': 'Кулирная гладь',
                'plated': 'Платированная гладь',
                'plush': 'Плюшевое переплетение'
            };
            
            let extraInfo = '';
            if (weaving === 'plush' && V) {
                extraInfo = `<br>Высота ворса (V) = ${V.toFixed(3)} мм`;
            }
            
            paramsDiv.innerHTML = `
                <strong>${weavingNames[weaving] || weaving}</strong><br>
                ${typeNames[type] || type}<br>
                T = ${data.T} текс | d = ${d.toFixed(3)} мм<br>
                A = ${A.toFixed(3)} мм | B = ${B.toFixed(3)} мм
                ${extraInfo}
            `;
        }
        
        const ROWS = 14;
        const COLS = 12;
        
        console.log(`Тип пряжи: ${type}, переплетение: ${weaving}`);
        
        let currentPairSpacingMultiplier = PAIR_SPACING_MULTIPLIER;
        let currentPairOffsetZ = PAIR_OFFSET_Z;
        
        if (type === 'option15') {
            currentPairSpacingMultiplier = -0.7;
            currentPairOffsetZ = 3;
            console.log('Option 15 (Текст. эластик): специальные параметры');
        } 
        else if (type === 'option16') {
            currentPairSpacingMultiplier = -0.5;
            currentPairOffsetZ = 7.5;
            console.log('Option 16 (Текст. полиэфир): специальные параметры');
        }
        else if (T > 60) {
            currentPairSpacingMultiplier = -0.4;
            currentPairOffsetZ = 2.6;
            console.log('T > 60 текс: специальные параметры');
        }
        
        lastFabricParams = { 
            d, A, B, ROWS, COLS, T, type, weaving,
            pairSpacingMultiplier: currentPairSpacingMultiplier, 
            pairOffsetZ: currentPairOffsetZ 
        };
        
        const pileHeight = (weaving === 'plush' && V) ? V : 0;
        
        const fabricGroup = createFabricGeometry(
            d, A, B, ROWS, COLS,
            ROW_DEPTH_OFFSET, ROW_OFFSET_X, ROW_OFFSET_Y, ROW_GAP_Y, ROW_BOTTOM_Z,
            currentPairSpacingMultiplier,
            currentPairOffsetZ,
            weaving,
            type,
            pileHeight,
            T
        );
        
        const box = new THREE.Box3().setFromObject(fabricGroup);
        const center = box.getCenter(new THREE.Vector3());
        fabricGroup.position.sub(center);
        
        return fabricGroup;
        
    } catch (error) {
        console.error('Ошибка загрузки:', error);
        return createFallbackFabric();
    }
}

function createFallbackFabric() {
    const group = new THREE.Group();
    for (let i = 0; i < 8; i++) {
        const box = new THREE.Mesh(
            new THREE.BoxGeometry(5, 0.2, 5),
            new THREE.MeshStandardMaterial({ color: 0xff6600, transparent: true, opacity: 0.5 })
        );
        box.position.set(0, -i * 3, 0);
        group.add(box);
    }
    return group;
}

async function main() {
    initScene();
    
    const loadingDiv = document.getElementById('loading');
    if (loadingDiv) loadingDiv.style.display = 'block';
    
    const fabric = await createFabricFromData();
    
    if (currentStructure) {
        scene.remove(currentStructure);
    }
    
    currentStructure = fabric;
    scene.add(currentStructure);
    
    const box = new THREE.Box3().setFromObject(currentStructure);
    const center = box.getCenter(new THREE.Vector3());
    controls.target.copy(center);
    controls.update();
    
    if (loadingDiv) loadingDiv.style.display = 'none';
    
    animate();
}

function animate() {
    animationId = requestAnimationFrame(animate);
    controls.update();
    renderer.render(scene, camera);
}

window.addEventListener('resize', () => {
    camera.aspect = window.innerWidth / window.innerHeight;
    camera.updateProjectionMatrix();
    renderer.setSize(window.innerWidth, window.innerHeight);
});

window.addEventListener('beforeunload', () => {
    if (animationId) cancelAnimationFrame(animationId);
    if (renderer) renderer.dispose();
});

window.rebuildWithOffset = async function ({ depth, offsetX, offsetY, gapY, bottomZ, pairSpacingMultiplier, pairOffsetZ } = {}) {
    if (typeof depth === 'number') ROW_DEPTH_OFFSET = depth;
    if (typeof offsetX === 'number') ROW_OFFSET_X = offsetX;
    if (typeof offsetY === 'number') ROW_OFFSET_Y = offsetY;
    if (typeof gapY === 'number') ROW_GAP_Y = gapY;
    if (typeof bottomZ === 'number') ROW_BOTTOM_Z = bottomZ;
    
    if (typeof pairSpacingMultiplier === 'number') {
        PAIR_SPACING_MULTIPLIER = pairSpacingMultiplier;
        if (lastFabricParams) {
            lastFabricParams.pairSpacingMultiplier = pairSpacingMultiplier;
        }
    }
    
    if (typeof pairOffsetZ === 'number') {
        PAIR_OFFSET_Z = pairOffsetZ;
        if (lastFabricParams) {
            lastFabricParams.pairOffsetZ = pairOffsetZ;
        }
    }
    
    if (currentStructure) scene.remove(currentStructure);
    
    const loadingDiv = document.getElementById('loading');
    if (loadingDiv) loadingDiv.style.display = 'block';
    
    currentStructure = await createFabricFromData();
    scene.add(currentStructure);
    
    const box = new THREE.Box3().setFromObject(currentStructure);
    const center = box.getCenter(new THREE.Vector3());
    controls.target.copy(center);
    controls.update();
    
    if (loadingDiv) loadingDiv.style.display = 'none';
};

main();