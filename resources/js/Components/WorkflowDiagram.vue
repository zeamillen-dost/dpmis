<script setup>
import * as go from 'gojs'
import { onMounted, ref } from 'vue'
const selectedStatus = ref(null)
const showStatusForm = ref(false)

const props = defineProps({
  role: { type: String, default: 'AllWorkflowTransitions' }, // or DivisionChief, Proponent, etc.
})

// diagram reference
const diagramDiv = ref(null)

onMounted(() => {
  initDiagram(props.role)
})

function initDiagram(role) {
  const $ = go.GraphObject.make

  const diagram = $(go.Diagram, diagramDiv.value, {
    initialAutoScale: go.Diagram.Uniform,
    contentAlignment: go.Spot.Center,
    layout: $(go.ForceDirectedLayout, {
      maxIterations: 200,
      defaultSpringLength: 30,
      defaultElectricalCharge: 100,
    }),
  })

  // node template
  diagram.nodeTemplate = $(
    go.Node,
    'Auto',
    { locationSpot: go.Spot.Center },
    $(go.Shape, 'RoundedRectangle', { strokeWidth: 1 }, new go.Binding('fill', 'color')),
    $(go.TextBlock, { font: 'bold 10pt helvetica, arial, sans-serif', margin: 10 }, new go.Binding('text', 'text'))
  )

  // link template
  diagram.linkTemplate = $(
    go.Link,
    {
      curve: go.Link.Bezier,
      adjusting: go.Link.Stretch,
      reshapable: true,
      toShortLength: 3,
    },
    new go.Binding('points').makeTwoWay(),
    new go.Binding('curviness'),
    $(go.Shape, { strokeWidth: 3 }, new go.Binding('stroke', 'color')),
    $(go.Shape, { toArrow: 'standard', stroke: 'black' }, new go.Binding('fill', 'color')),
    $(
      go.Panel,
      'Auto',
      $(go.Shape, {
        fill: $(go.Brush, 'Radial', {
          0: 'rgb(255,255,255)',
          0.3: 'rgb(255,255,255)',
          1: 'rgba(255,255,255,0)',
        }),
        stroke: null,
      }),
      $(
        go.TextBlock,
        {
          textAlign: 'center',
          width: 150,
          font: '10pt helvetica, arial, sans-serif',
          stroke: 'black',
          margin: 1,
        },
        new go.Binding('text', 'text')
      )
    )
  )

  // role-specific data (for now, static — later you can load via API)
  let nodeDataArray = []
  let linkDataArray = []

  switch (role) {
    case 'DivisionChief':
      nodeDataArray = [
        { key: 3, text: 'Received', color: '#a1c2f0' },
        { key: 40, text: 'Forwarded to council', color: '#44cff5' },
        { key: 4, text: 'Forwarded & assigned to PPS', color: '#74a0ed' },
        { key: 5, text: 'Assigned', color: '#5c71fa' },
        { key: 30, text: 'Forwarded to senior officer', color: '#5c71fa' },
        { key: 33, text: 'In-house review', color: '#74a0ed' },
      ]
      linkDataArray = [
        { from: 3, to: 40, text: 'Forward to council', color: '#44cff5' },
        { from: 4, to: 5, text: 'Assign to project officer', color: '#5c71fa' },
        { from: 5, to: 30, text: 'Assign to senior officer', color: '#5c71fa' },
        { from: 33, to: 4, text: 'Forward to other division', color: '#74a0ed' },
      ]
      break

    case 'Proponent':
      nodeDataArray = [
        { key: 1, text: 'Draft', color: '#f0ebeb' },
        { key: 2, text: 'New proposal', color: '#d8e3ed' },
        { key: 4, text: 'Forwarded to PPS', color: '#74a0ed' },
        { key: 11, text: 'Returned for revision', color: '#f07676' },
        { key: 12, text: 'Revised', color: '#faf573' },
      ]
      linkDataArray = [
        { from: 1, to: 2, text: 'Submit proposal', color: '#d8e3ed' },
        { from: 2, to: 11, text: 'Returned for revision', color: '#f07676' },
        { from: 11, to: 12, text: 'Submit revised proposal', color: '#faf573' },
      ]
      break

    default:
      // full workflow example
      nodeDataArray = [
        { key: 1, text: 'Draft', color: '#f0ebeb' },
        { key: 2, text: 'New proposal', color: '#d8e3ed' },
        { key: 3, text: 'Received', color: '#a1c2f0' },
        { key: 4, text: 'Forwarded to PPS', color: '#74a0ed' },
        { key: 5, text: 'Assigned', color: '#5c71fa' },
        { key: 16, text: 'Approved', color: '#b5f2af' },
      ]
      linkDataArray = [
        { from: 1, to: 2, text: 'Submit proposal', color: '#d8e3ed' },
        { from: 2, to: 3, text: 'Receive proposal', color: '#a1c2f0' },
        { from: 3, to: 4, text: 'Forward & assign', color: '#74a0ed' },
        { from: 4, to: 5, text: 'Assign officer', color: '#5c71fa' },
        { from: 5, to: 16, text: 'Approve project', color: '#b5f2af' },
      ]
      break
  }

  diagram.model = new go.GraphLinksModel(nodeDataArray, linkDataArray)
}
</script>

<template>
  <div>
    <h2 class="text-lg font-semibold text-gray-700 mb-3">{{ role }} Workflow</h2>
    <div ref="diagramDiv" class="border border-gray-300 bg-gray-50 rounded-md" style="height: 700px; width: 100%"></div>
  </div>
</template>
