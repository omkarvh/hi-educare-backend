/**
 * Face Vector Extraction Script
 * 
 * Used by Laravel's `php artisan face:generate-vectors` command.
 * Extracts a 128-d face descriptor from an image file using @vladmandic/face-api.
 * 
 * Setup:
 *   cd scripts/
 *   npm install @vladmandic/face-api canvas @tensorflow/tfjs-node
 * 
 * Usage:
 *   node extract_face_vector.js /path/to/photo.jpg
 * 
 * Output (stdout):
 *   {"vector": [0.023, -0.156, ...128 floats]}
 *   or
 *   {"error": "No face detected"}
 */

const path = require('path');
const fs = require('fs');

async function main() {
    const imagePath = process.argv[2];

    if (!imagePath || !fs.existsSync(imagePath)) {
        console.log(JSON.stringify({ error: 'File not found: ' + (imagePath || 'no path provided') }));
        process.exit(1);
    }

    try {
        // Dynamic imports to allow graceful failure messages
        const faceapi = require('@vladmandic/face-api');
        const canvas = require('canvas');
        const tf = require('@tensorflow/tfjs-node');

        const { Canvas, Image, ImageData } = canvas;
        faceapi.env.monkeyPatch({ Canvas, Image, ImageData });

        // Load AI models from the local face-models directory
        const modelPath = path.join(__dirname, 'face-models');

        if (!fs.existsSync(modelPath)) {
            console.log(JSON.stringify({ error: 'Model directory not found: ' + modelPath }));
            process.exit(1);
        }

        await faceapi.nets.ssdMobilenetv1.loadFromDisk(modelPath);
        await faceapi.nets.faceLandmark68Net.loadFromDisk(modelPath);
        await faceapi.nets.faceRecognitionNet.loadFromDisk(modelPath);

        // Load and process the image
        const img = await canvas.loadImage(imagePath);
        const detection = await faceapi
            .detectSingleFace(img)
            .withFaceLandmarks()
            .withFaceDescriptor();

        if (!detection) {
            console.log(JSON.stringify({ error: 'No face detected in image' }));
            process.exit(0);
        }

        // Output the 128-d vector as JSON
        const vector = Array.from(detection.descriptor);
        console.log(JSON.stringify({ 
            vector: vector,
            confidence: detection.detection.score
        }));

    } catch (err) {
        console.log(JSON.stringify({ error: err.message }));
        process.exit(1);
    }
}

main();
