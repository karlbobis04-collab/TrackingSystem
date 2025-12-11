var express = require('express');
var router = express.Router();
var moment = require('moment');
const dotenv = require('dotenv').config();
var axios = require('axios').default;


axios.defaults.baseURL = process.env.GS_URL;
axios.defaults.withCredentials = true;

/* GET users listing. */
router.post('/position', function (req, res, next) {
	var position = req.body.position;
	var device = req.body.device;
	var posAttr = {}
	var eventVal = "";
	var data = {};

	for (const key in position.attributes) {
		posAttr[key] = position.attributes[key].toString();

		if (key == "alarm") {
			eventVal = position.attributes[key].toString();
		}
	}


	if (position.valid) {
		console.log(moment(new Date()).format("yyyy-MM-DD hh:mm:ss"));
	var factor = 1.852;
	var speedVal = position.speed * factor;
		data = {
			op: "loc",
			imei: device.uniqueId,
			dt_tracker: moment(new Date()).format("yyyy-MM-DD hh:mm:ss"),
			lat: position.latitude.toString(),
			lng: position.longitude.toString(),
			altitude: position.altitude.toString(),
			speed: speedVal.toString(),
			angle: position.course.toString(),
			protocol: position.protocol,
			net_protocol: "tcp",
			params: JSON.stringify(posAttr),
			loc_valid: "1",
			event: eventVal,
			ip: "",
			port: "",
			deviceId: device.id.toString(),
		};
	} else {
		data = {
			op: "noloc",
			imei: device.uniqueId,
			protocol: position.protocol,
			net_protocol: "tcp",
			params: JSON.stringify(posAttr),
			event: eventVal,
			ip: "",
			port: "",
			deviceId: device.id.toString(),
		};
	}

	axios({
		url: '/http/listener.php',
		method: 'post',
		headers: {
			'Content-Type': 'application/json'
		},
		data: JSON.stringify([data])
	})
		.then(function (response) {
			console.log(response.data);
			res.send(response.data)
		})
		.catch(function (error) {
			console.log("error");
			console.log(error)
		})
});


module.exports = router;
