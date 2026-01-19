import { hexToRgb } from '@layouts/utils'


// 👉 Colors variables
const colorVariables = themeColors => {
  const themeSecondaryTextColor = `rgba(${hexToRgb(themeColors.colors['on-surface'])},${themeColors.variables['medium-emphasis-opacity']})`
  const themeDisabledTextColor = `rgba(${hexToRgb(themeColors.colors['on-surface'])},${themeColors.variables['disabled-opacity']})`
  const themeBorderColor = `rgba(${hexToRgb(String(themeColors.variables['border-color']))},${themeColors.variables['border-opacity']})`
  const themePrimaryTextColor = `rgba(${hexToRgb(themeColors.colors['on-surface'])},${themeColors.variables['high-emphasis-opacity']})`
    
  return { themeSecondaryTextColor, themeDisabledTextColor, themeBorderColor, themePrimaryTextColor }
}

// let primiryValue  = 0 
// axiosIns.get('getInscriptionsByCycles_/').then(res=>{
//   primiryValue = res.data.cycles[1].inscriptions + res.data.cycles[1].reinscriptions
// }).catch(err=>{
//   console.log(err)
// })
const donutColors =[ 
  '#fdd835',
  '#00d4bd',
  '#826bf8',
  '#ffa1a1',
  "#F3CBBD",
  "#D3CCCA",
  "#FBECDB",
  "#90CDC3",
  "#AF8C72",
  "#938F43",
  "#C6AC85",
  "#E2E5CB",
  "#D9C2BD",
  "#A2C4C6",
  "#82B2B8",
  "#874741",
  "#CA9C95",
  "#40393E",
  "#E5E4E5",
  "#897C87",
  "#46302B",
  "#76504E",
  "#D3CCCA",
  "#A37E7E",
  "#86736C",
]

export const getDonutChartConfig = (themeColors,setLabel,setData) => {

  console.log("data => ",setData)
  console.log("label => ",setLabel)
  
  // const donutColors = {
  //   series1: '#fdd835',
  //   series2: '#00d4bd',
  //   series3: '#826bf8',
  //   series5: '#ffa1a1',
  // }

  const { themeSecondaryTextColor, themePrimaryTextColor } = colorVariables(themeColors)
  
  return {
    stroke: { width: 0 },
    
    labels:setLabel,
    
    colors: donutColors,
    dataLabels: {
      enabled: true,
    },
    legend: {
      position: 'bottom',
      markers: { offsetX: -3 },
      labels: { colors: themeSecondaryTextColor },
      itemMargin: {
        vertical: 3,
        horizontal: 10,
      },
    },
    plotOptions: {
      pie: {
        donut: {
          labels: {
            show: true,
            name: {
              fontSize: '1.5rem',
            },
            value: {
              fontSize: '1.5rem',
              color: themeSecondaryTextColor,
              formatter: val => `${parseInt(val, 10)}`,
            },
    
            total: {
              show: true,
    
              fontSize: '1.5rem',
              label: setLabel[0],
              formatter: () => setData[0] ,

              // color: themePrimaryTextColor,
              color: donutColors.series5,
            },
          },
        },
      },
    },
    responsive: [
      {
        breakpoint: 992,
        options: {
          chart: {
            height: 380,
          },
          legend: {
            position: 'bottom',
          },
        },
      },
      {
        breakpoint: 576,
        options: {
          chart: {
            height: 320,
          },
          plotOptions: {
            pie: {
              donut: {
                labels: {
                  show: true,
                  name: {
                    fontSize: '1rem',
                  },
                  value: {
                    fontSize: '1rem',
                  },
                  total: {
                    fontSize: '1rem',
                  },
                },
              },
            },
          },
        },
      },
    ],
  }
}
